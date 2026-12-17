<?php

namespace  App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;
use App\Models\ClientAdmin;
use Illuminate\Support\Facades\Auth;

class RoleController extends Controller
{
    // public function __construct()
    // {
    //     $this->middleware('permission:view role', ['only' => ['index']]);
    //     $this->middleware('permission:create role', ['only' => ['create','store','addPermissionToRole','givePermissionToRole']]);
    //     $this->middleware('permission:update role', ['only' => ['update','edit']]);
    //     $this->middleware('permission:delete role', ['only' => ['destroy']]);
    // }
    protected $fms_id = null;
    protected $data = [];
    public function __construct()
    {
        $this->middleware('multiple');
        $this->middleware(function ($request, $next) {
            if (Auth::check()) {
                $this->fms_id = Auth::user()->client_id;
                $this->data['clientadmin'] = ClientAdmin::where('client_id', $this->fms_id)->first();

                // Roles decide what every other user may do, so this screen is not for
                // everybody: the platform owner, or a user who may view roles.
                $user = Auth::user();
                abort_unless(
                    $user->hasRole('owner') || $user->can('view roles'),
                    403,
                    'You do not have access to roles.'
                );
            }

            return $next($request);
        });
    }

    /** The platform owner manages the shipped roles; a client manages only its own. */
    private function isOwner(): bool
    {
        return auth()->check() && auth()->user()->hasRole('owner');
    }

    /**
     * Resolve a role this user is allowed to change.
     *
     * A client used to be able to pass any id — including `owner`, `admin` or a role
     * belonging to another business — to edit, update or delete. Now a client only ever
     * reaches the roles it created itself, and the shipped roles stay read only.
     */
    private function ownRole($id): Role
    {
        $role = Role::where('id', $id)->firstOrFail();

        if (! $this->isOwner()) {
            abort_unless((int) $role->client_id === (int) $this->fms_id, 404, 'Role not found.');
        }

        abort_if(strtolower($role->name) === 'owner', 403, 'This role cannot be changed here.');

        return $role;
    }

    public function index()
    {
        $clientID = auth::user()->client_id;

        // shipped roles (client_id null) are listed so they can be assigned to staff,
        // but they are read only for a client
        $roles = Role::where('client_id', $clientID)->orWhereNull('client_id')->get();

        $this->data['roles'] = $roles;
        $this->data['editableIds'] = $roles->filter(function ($role) use ($clientID) {
            if (strtolower($role->name) === 'owner') {
                return false;
            }

            return $this->isOwner() || (int) $role->client_id === (int) $clientID;
        })->pluck('id')->all();

        return view('dashboards.owner.roles_permission.index', $this->data);
    }

    public function create()
    {
        $this->data["permissions"] = Permission::where('scope', 'client')->get();
        return view('dashboards.owner.roles_permission.createroles', $this->data);
    }

    public function store(Request $request)
    {
       $request->validate([
        'name' => 'required'
       ]);

       $clientID = Auth::user()->client_id;
       $guardName = 'web';

       $role = Role::create([
           "name" => $request->name, 
           "client_id" => $clientID, 
           "guard_name" => $guardName
       ]);
       
       $role->syncPermissions($request->permissions);
       return redirect('roles')->with('status','Role Created Successfully');
    }

    public function edit($role)
    {
        $this->data['roles'] = $this->ownRole($role);
        $this->data['permissions'] = Permission::all();
        return view('dashboards.owner.roles_permission.edit', $this->data);

    }

    public function update(Request $request, Role $role)
    {
        if (! $this->isOwner()) {
            abort_unless((int) $role->client_id === (int) $this->fms_id, 404, 'Role not found.');
        }
        abort_if(strtolower($role->name) === 'owner', 403, 'This role cannot be changed here.');

        $request->validate([
            'name' => [
                'required',
                'string',
                'unique:roles,name,'.$role->id
            ],
            'permissions' => 'array'
        ]);

        $role->update([
            'name' => $request->name
        ]);

        $role->syncPermissions($request->permissions ?? []);

        return redirect('roles')->with('status','Role Updated Successfully');
    }

    public function destroy($role = null, $roleId = null)
    {
        // the resource route names the parameter {role}, the extra owner route {roleId}
        $role = $this->ownRole($role ?? $roleId ?? request()->route('roleId'));

        // deleting a role that people still hold would lock them out silently
        $holders = DB::table('model_has_roles')->where('role_id', $role->id)->count();

        if ($holders > 0) {
            return redirect('roles')->with('error', 'This role is still assigned to ' . $holders . ' user(s). Move them to another role first.');
        }

        $role->delete();

        return redirect('roles')->with('status','Role Deleted Successfully');
    }

    public function addPermissionToRole($roleId)
    {
        $permissions = Permission::get();
        $role = $this->ownRole($roleId);
        $rolePermissions = DB::table('role_has_permissions')
                                ->where('role_has_permissions.role_id', $role->id)
                                ->pluck('role_has_permissions.permission_id','role_has_permissions.permission_id')
                                ->all();

        return view('role-permission.role.add-permissions', [
            'role' => $role,
            'permissions' => $permissions,
            'rolePermissions' => $rolePermissions
        ]);
    }

    public function givePermissionToRole(Request $request, $roleId)
    {
        $request->validate([
            'permission' => 'required'
        ]);

        $role = $this->ownRole($roleId);
        $role->syncPermissions($request->permission);

        return redirect()->back()->with('status','Permissions added to role');
    }


    public function roleByPermission(Request $request, $roleId) {
        $roles = $this->ownRole($roleId);

        if($roles) {
            $permissions = $roles->permissions;

            foreach($permissions as $permission){
                echo $permission->name . "<br>";
            }
        }else {
            echo "Role not found";
        }
        return view('dashboards.owner.roles_permission.show', ['role' => $roles]);

    }
}