<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\LoadPackageHelper;
use Illuminate\Http\Request;
use App\Models\Container;
use App\Models\ClientAdmin;
use App\Models\Containerloading;
use App\Models\Loadpackage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\View\View;
use Barryvdh\DomPDF\Facade\Pdf;

class ContainerController extends Controller
{
    protected $data = [];

    protected $fms_id = null;

    public function __construct()
    {
        $this->middleware('multiple');
        $this->middleware(function ($request, $next) {
            if (Auth::check()) {
                $this->fms_id = Auth::user()->client_id;
                $this->data['clientadmin'] = ClientAdmin::where('client_id', $this->fms_id)->first();
            }

            return $next($request);
        });
    }

    public function index()
    {
        $this->data['containers'] = Container::where('client_id', $this->fms_id)->get();
        return view('dashboards.admin.containers.index', $this->data);
    }

    public function create()
    {
        $this->authorize('create', Container::class);
        return view('dashboards.admin.containers.create', $this->data);
    }

    public function validated_container(Request $request, Container $container = null): array
    {
        return $request->validate([
            'container_volume' => ['required', 'string', 'max:255'],
            'container_size' => ['required', 'string', 'max:255'],
            'container_number' => ['required', 'string', 'max:255'],
            'container_status' => 'required|in:Warehouse,OnVessel,Arrived_TZ-Port,ICD,Warehouse-HQ',
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Container::class);
        $validated = $this->validated_container($request);
        try {
            DB::beginTransaction();
            $container = new Container();
            $validated['client_id'] = $this->fms_id;
            $container->fill($validated);
            $container->save();
            DB::commit();
        } catch (\Throwable $th) {
            \DB::rollback();
            \Log::error($th->getMessage() . '' . $th->getTraceAsString());
            return redirect()->back()->with('error', 'Something went wrong');
        }
        return redirect()->route('admin.list.container')->with('success', 'Container Added Successfuly');
    }

    public function show(Request $request, Container $container): View
    {
        abort_unless((int) $container->client_id === (int) $this->fms_id, 404);

        $this->authorize('view', $container);
        $this->data['container'] = $container;
        return view('dashboards.admin.containers.show', $this->data);
    }

    public function edit(Container $container)
    {
        abort_unless((int) $container->client_id === (int) $this->fms_id, 404);

        $this->authorize('update', $container);
        $this->data['container'] = $container;
        return view('dashboards.admin.containers.edit', $this->data);
    }

    public function update(Request $request, Container $container)
    {
        abort_unless((int) $container->client_id === (int) $this->fms_id, 404);

        $this->authorize('update', $container);
        $validated = $request->validate([
            'container_volume' => ['required', 'string', 'max:255'],
            'container_size' => ['required', 'string', 'max:255'],
            'container_number' => ['required', 'string', 'max:255'],
            'container_status' => 'required|in:Warehouse,OnVessel,Arrived_TZ-Port,ICD,Warehouse-HQ',
        ]);
        $validated['client_id'] = $this->fms_id;
        $container->update($validated);
        return redirect()->route('admin.list.container')->with('success', 'Container Updated Successfuly');
    }

    public function delete(Request $request, $container)
    {
        $container = Container::where('id', $container)->where('client_id', $this->fms_id)->firstOrFail();
        $this->authorize('delete', $container);
        $container->delete();
        return redirect()->route('admin.list.container')->with('success', 'Container Deleted Successfuly ');
    }

    

    public function loadContainer($container)
    {
        // tenant first: the container must be ours and the pool of cargo is only ours
        $container = Container::where('id', $container)->where('client_id', $this->fms_id)->firstOrFail();
        $availableLoads = Loadpackage::where('client_id', $this->fms_id)
            ->whereNull('container_id')
            ->orderBy('load_volume', 'desc')
            ->get();

        // Define tolerance levels as absolute volume differences
        $toleranceLevels = [
            0.1, 
            0.5, 
            1.0, 
            2.0, 
        ];

        $selectedLoads = null;
        $bestDifference = PHP_FLOAT_MAX;
        $bestTolerance = null;

        foreach ($toleranceLevels as $tolerance) {
            $result = $this->findOptimalLoadCombination($availableLoads, $container->container_volume, tolerance: $tolerance);

            if ($result) {
                $totalVolume = collect($result)->sum('load_volume');
                $difference = abs($container->container_volume - $totalVolume);

                
                if ($difference < $bestDifference) {
                    $selectedLoads = $result;
                    $bestDifference = $difference;
                    $bestTolerance = $tolerance;
                }
            }
        }

        if ($selectedLoads) {
            $totalVolume = collect($selectedLoads)->sum('load_volume');
            $volumeDifference = abs($container->container_volume - $totalVolume);
            $volumeDifferencePercentage = ($volumeDifference / $container->container_volume) * 100;

            foreach ($selectedLoads as $load) {
                $load->container_id = $containerId;
                $load->save();
                Containerloading::create([
                    'loadpackage_id' => $load->id,
                    'container_id' => $containerId,
                    'client_id' => $load->client_id,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => sprintf('Loads successfully added to container (Volume difference: %.3f units / %.2f%%)', $volumeDifference, $volumeDifferencePercentage),
                'loads' => $selectedLoads,
                'total_volume' => round($totalVolume, 3),
                'container_volume' => round($container->container_volume, 3),
                'volume_difference' => round($volumeDifference, 3),
                'volume_difference_percentage' => round($volumeDifferencePercentage, 3),
                'used_tolerance' => $bestTolerance,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No suitable load combination found',
        ]);
    }

    private function findOptimalLoadCombination($loads, $containerVolume, $currentCombination = [], $currentVolume = 0, $tolerance = 0.5, $bestCombination = null, $bestDifference = PHP_FLOAT_MAX)
    {
        // Calculate absolute difference
        $currentDifference = abs($containerVolume - $currentVolume);

        // If current combination is better than the best found so far and within tolerance
        if ($currentVolume > 0 && $currentDifference <= $tolerance && $currentDifference < $bestDifference) {
            $bestCombination = $currentCombination;
            $bestDifference = $currentDifference;
        }

        // Stop if we've exceeded the container volume by more than the tolerance
        if ($currentVolume > $containerVolume + $tolerance) {
            return $bestCombination;
        }

        // Stop if remaining volume is too small to be meaningful
        if ($containerVolume - $currentVolume < 0.001) {
            return $bestCombination;
        }

        foreach ($loads as $index => $load) {
            if (in_array($load, $currentCombination)) {
                continue;
            }

            $newCombination = $currentCombination;
            $newCombination[] = $load;
            $newVolume = $currentVolume + $load->load_volume;

            $result = $this->findOptimalLoadCombination($loads, $containerVolume, $newCombination, $newVolume, $tolerance, $bestCombination, $bestDifference);

            if ($result !== null) {
                $resultVolume = collect($result)->sum('load_volume');
                $resultDifference = abs($containerVolume - $resultVolume);

                if ($resultDifference < $bestDifference) {
                    $bestCombination = $result;
                    $bestDifference = $resultDifference;
                }
            }
        }

        return $bestCombination;
    }

    public function generateContainerloads($containerId)
    {
        $container = Container::where('id', $containerId)->where('client_id', $this->fms_id)->firstOrFail();
        $loads = Containerloading::where('container_id', $containerId)
            ->where('client_id', $this->fms_id)
            ->with(['loadpackage', 'client'])
            ->get();

        if ($loads->isEmpty()) {
            return back()->with('error', 'No loads found for this container.');
        }

        $client = $container->containerloadings->first()->client;

        if (!$client) {
            return back()->with('error', 'Client information is missing for this container.');
        }

        $totalLoadVolume = $container->containerloadings->sum(function ($loading) {
            return $loading->loadpackage->load_volume ?? 0;
        });

        $pdf = Pdf::loadView('dashboards.admin.containers.containerloadspdf', [
            'container' => $container,
            'loads' => $loads,
            'client' => $client,
            'totalLoadVolume' => $totalLoadVolume,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('container-loadlist-' . $container->id . '.pdf');
    }


    public function showloadstoload($id)
    {
        // the container has to belong to us before we show (or attach) anything
        Container::where('id', $id)->where('client_id', $this->fms_id)->firstOrFail();

        // the container is ours, so everything attached to it is ours
        $loadedIdsForContainer = ContainerLoading::where('container_id', $id)
            ->pluck('loadpackage_id')
            ->toArray();

        // "already booked anywhere" must only look at our own cargo — this used to be
        // the whole table, which is how other businesses' loads appeared in the list
        $allLoadedIds = ContainerLoading::whereHas('loadpackage', function ($query) {
            $query->where('client_id', $this->fms_id);
        })->pluck('loadpackage_id')->toArray();

        $allloads = LoadPackage::where('client_id', $this->fms_id)
            ->where(function ($query) use ($allLoadedIds, $loadedIdsForContainer) {
                $query->whereNotIn('id', $allLoadedIds)
                      ->orWhereIn('id', $loadedIdsForContainer);
            })->get();

        return view('dashboards.admin.containers.modal_load_content', [
            'allloads' => $allloads,
            'container_id' => $id,
            'loadedIdsForContainer' => $loadedIdsForContainer
        ]);
    }

    public function attachPackagetoContainer(Request $request, $id)
    {
        // never trust the ids in the URL or in the form
        Container::where('id', $id)->where('client_id', $this->fms_id)->firstOrFail();

        $packageIds = $request->package_ids ?? [];

        ContainerLoading::where('container_id', $id)->delete();

        $clientName = auth()->user()->client->client_name ?? 'Our Company';

        foreach ($packageIds as $packageId) {
            $load = LoadPackage::with(['unittype', 'customer'])
                ->where('id', $packageId)
                ->where('client_id', $this->fms_id)
                ->first();

            if (!$load) continue;

            ContainerLoading::create([
                'loadpackage_id' => $packageId,
                'container_id' => $id,
                'client_id' => $load->client_id,
            ]);

            $response = LoadPackageHelper::sendCustomerNotificationafterLoading(
                $load->customer_id,
                $load->load_no,
                $load->load_delivery_date,
                $load->containers->first()->container_number ?? '',
                $load->id
            );

            if (!$response['success']) {
                \Log::warning("Failed to send message for Load #{$load->load_no}: " . $response['message']);
            }
        }

        return response()->json(['success' => true]);
    }

}
