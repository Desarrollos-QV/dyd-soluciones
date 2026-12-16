<?php

namespace App\Exports;

use App\Models\Cliente;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClientesExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    public function collection()
    {
        return Cliente::withCount('unidades')->orderBy('nombre', 'ASC')->get();
    }

    public function title(): string
    {
        return 'Lista de Clientes';
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nombre',
            'Correo Electrónico',
            'Sexo / Identidad',
            'Teléfono de Contacto',
            'Número Alterno / Emergencias',
            'Dirección Personal',
            'Empresa',
            'Tipo de Empresa',
            'Dirección de Empresa',
            'Unidades Asignadas',
            'Fecha de Registro',
        ];
    }

    public function map($cliente): array
    {
        $sexo = match ($cliente->sex) {
            'male'   => 'Masculino',
            'female' => 'Femenino',
            default  => $cliente->sex ?: '-',
        };

        return [
            $cliente->id,
            ucwords($cliente->nombre),
            $cliente->email ?: 'Sin correo',
            $sexo,
            $cliente->numero_contacto,
            $cliente->numero_alterno ?: '-',
            $cliente->direccion,
            $cliente->empresa,
            $cliente->tipo_empresa,
            $cliente->direccion_empresa,
            $cliente->unidades_count ?? 0,
            $cliente->created_at ? $cliente->created_at->format('d/m/Y H:i') : '-',
        ];
    }
}
