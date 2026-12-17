<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        // Datos de usuario
        'name', 
        'email', 
        'telefono', 
        'password', 
        'role', 
        'parent_id', 
        'permission', 
        'permissions',
        'is_active',
    
        // Datos para Tecnico
        'avatar',
        'identificacion',
        'lastname',
        'schooling',
        'experience',
        'licence',
        'vehicle',
        'tools',
        'skills',
        'uniform',

        // Datos para vendedores
    ];

    
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */


    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function serviciosAgendados()
    {
        return $this->hasMany(ServiciosAgendado::class);
    }

    public function solicitudes()
    {
        return $this->hasMany(SolicitudInstalacion::class);
    }

    public function otrosServicios()
    {
        return $this->hasMany(OtroServicio::class);
    }

    // Relación: Subcuentas de un administrador
    public function subaccounts()
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    // Relación: Usuario padre (admin principal)
    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isSubadmin()
    {
        return $this->role === 'subadmin';
    }

    public function isTecnico()
    {
        return $this->role === 'tecnico';
    }

    public function isSeller()
    {
        return $this->role === 'seller';
    }

    /**
     * Get the user's is Super Admin.
     */
    public function isSuperAdmin()
    {
        if ($this->permissions == 'full_access') {
            return $this->id;
        }
        return false;
    }

    /**
     * Get the user's permissions.
     */
    public function hasPermission($section)
    {
        // 1. Administrador con acceso completo
        if ($this->role === 'admin' || $this->permissions === 'full_access') {
            return true;
        }

        // 2. Técnico: acceso inherente a todas las rutas de su operación técnica
        if ($this->role === 'tecnico') {
            $tecnicoAllowed = [
                'home',
                'dashboard',
                'servicios_agendados.index',
                'servicios_agendados.inprogress',
                'servicios_agendados.performed',
                'servicios_agendados.edit',
                'servicios_agendados.show',
                'servicios_agendados.update',
                'servicios_agendados.firmar',
                'servicios_agendados.generarPDF',
                'servicios_agendados.seePhotoRecord',
                'servicios_agendados.delete-file',
                'firmar.conformidad.guardar',
                'notifications.index',
                'notifications.read',
                'notifications.count',
            ];
            if (in_array($section, $tecnicoAllowed)) {
                return true;
            }
        }

        $permissions = array_filter(array_map('trim', explode(',', $this->permissions ?? '')));

        if (in_array($section, $permissions) || $this->permissions == 'limited_access') {
            return true;
        }

        // Rutas auxiliares GET/AJAX heredadas por módulo para subcuentas existentes
        $impliedPermissions = [
            'collections.getCollecionAll' => ['collections.index'],
            'collections.show'            => ['collections.index'],
            'collections.inprogress'      => ['collections.index'],
            'collections.completed'       => ['collections.index'],
            'collections.edit'            => ['collections.index', 'collections.create'],
            'clientes.show'               => ['clientes.index'],
            'clientes.downloadDocs'       => ['clientes.index'],
            'clientes.unidades'           => ['clientes.index', 'assignements.index', 'assignements.create', 'assignements.edit', 'servicios.index'],
            'clientes.exportExcel'        => ['clientes.index'],
            'unidades.show'               => ['unidades.index'],
            'unidades.fetchUploads'       => ['unidades.index'],
            'unidades.deleteUploads'      => ['unidades.index', 'unidades.edit'],
            'unidades.assign'             => ['unidades.index', 'unidades.edit'],
            'unidades.assignDisp'         => ['unidades.index', 'unidades.edit'],
            'unidades.assignDevice'       => ['unidades.index', 'unidades.edit'],
            'unidades.assignSIM'          => ['unidades.index', 'unidades.edit'],
            'assignements.show'           => ['assignements.index', 'servicios.index'],
            'assignements.inprogress'     => ['assignements.index', 'servicios.index'],
            'assignements.performed'      => ['assignements.index', 'servicios.index'],
            'assignements.assign'         => ['assignements.index', 'servicios.index', 'assignements.edit'],
            'reportes.index'              => ['reports.index', 'reportes.index'],
            'reportes.units'              => ['reports.index', 'reportes.index'],
            'reportes.exportarExcel'      => ['reports.index', 'reportes.index'],
            'reportes.exportarExcelClients' => ['reports.index', 'reportes.index'],
            'historial-caja.getElement'   => ['historial-caja.index'],
            'historial-caja.exportarExcel' => ['historial-caja.index'],
            'sellers.show'                => ['sellers.index'],
            'prospects.show'              => ['prospects.index'],
            'prospects.status'            => ['prospects.index', 'prospects.edit'],
            'prospects.assign'            => ['prospects.index', 'prospects.edit'],
            'devices.show'                => ['devices.index'],
            'simcontrol.show'             => ['simcontrol.index'],
            'tecnicos.show'               => ['tecnicos.index'],
        ];

        if (isset($impliedPermissions[$section])) {
            foreach ($impliedPermissions[$section] as $parentPerm) {
                if (in_array($parentPerm, $permissions)) {
                    return true;
                }
            }
        }

        return false;
    }


    public function setPermissions($data)
    {
        
        // dashboard
        // subaccounts
        // clientes
        // tecnicos
        // inventario
        // gastos
        // reports
        // servicios
        // reportes_services
        $permission = [];
        foreach ($data as $perms => $value) {
            switch ($perms) {
                case 'dashboard':
                    $permission[] = 'dashboard';
                    break;
                case 'subaccounts':
                    $permission[] = 'subaccounts.index';
                    $permission[] = 'subaccounts.create';
                    $permission[] = 'subaccounts.edit';
                    break;
                case 'prospects':
                    $permission[] = 'prospects.index';
                    $permission[] = 'prospects.create';
                    $permission[] = 'prospects.edit';
                    break;
                case 'sellers':
                    $permission[] = 'sellers.index';
                    $permission[] = 'sellers.create';
                    $permission[] = 'sellers.edit';
                    break;
                case 'clientes':
                    $permission[] = 'clientes.index';
                    $permission[] = 'clientes.create';
                    $permission[] = 'clientes.edit';
                    $permission[] = 'clientes.show';
                    $permission[] = 'clientes.downloadDocs';
                    $permission[] = 'clientes.unidades';
                    break;
                case 'unidades':
                    $permission[] = 'unidades.index';
                    $permission[] = 'unidades.create';
                    $permission[] = 'unidades.edit';
                    break;
                case 'tecnicos':
                    $permission[] = 'tecnicos.index';
                    $permission[] = 'tecnicos.create';
                    $permission[] = 'tecnicos.edit';
                    break;
                case 'inventario':
                    $permission[] = 'inventario.index';
                    $permission[] = 'inventario.create';
                    $permission[] = 'inventario.edit';
                    break;
                case 'devices':
                    $permission[] = 'devices.index';
                    $permission[] = 'devices.create';
                    $permission[] = 'devices.edit';
                    break;
                case 'simcontrol':
                    $permission[] = 'simcontrol.index';
                    $permission[] = 'simcontrol.create';
                    $permission[] = 'simcontrol.edit';
                    break;
                case 'gastos':
                    $permission[] = 'gastos.index';
                    $permission[] = 'gastos.create';
                    $permission[] = 'gastos.edit';
                    break;
                case 'historial-caja':
                    $permission[] = 'historial-caja.index';
                    $permission[] = 'historial-caja.create';
                    break;
                case 'collections':
                    $permission[] = 'collections.index';
                    $permission[] = 'collections.create';
                    $permission[] = 'collections.getCollecionAll';
                    $permission[] = 'collections.show';
                    break;
                case 'reports':
                    $permission[] = 'reports.index';
                    $permission[] = 'reports.create';
                    $permission[] = 'reports.edit';
                    $permission[] = 'reportes.index';
                    $permission[] = 'reportes.units';
                    $permission[] = 'reportes.exportarExcel';
                    $permission[] = 'reportes.exportarExcelClients';
                    break;
                case 'servicios':
                    $permission[] = 'assignements.index';
                    $permission[] = 'assignements.create';
                    $permission[] = 'assignements.edit';
                    break;
                case 'reportes_services':
                    $permission[] = 'reportes_services.index';
                    $permission[] = 'reportes_services.create';
                    $permission[] = 'reportes_services.edit';
                    break;
            }
        }

        return $permission;
    }
    public function reportes()
    {
        return $this->hasMany(ReporteIngresoEgreso::class);
    }

}
