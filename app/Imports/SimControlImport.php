<?php

namespace App\Imports;

use App\Models\SimControl;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class SimControlImport implements ToModel, WithHeadingRow, WithValidation
{
    public function prepareForValidation($data, $index)
    {
        if (isset($data['compañia']) && !isset($data['compania'])) {
            $data['compania'] = $data['compañia'];
        }
        if (isset($data['numero_sim'])) {
            $data['numero_sim'] = trim((string) $data['numero_sim']);
        }
        if (isset($data['numero_publico'])) {
            $data['numero_publico'] = trim((string) $data['numero_publico']);
        }
        if (isset($data['type'])) {
            $data['type'] = trim((string) $data['type']);
        }
        if (isset($data['compania'])) {
            $data['compania'] = trim((string) $data['compania']);
        }
        return $data;
    }

    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        $numeroSim = trim((string) ($row['numero_sim'] ?? ''));
        if ($numeroSim === '') {
            return null;
        }

        return new SimControl([
            'type'           => $row['type'] ?? 'GPS',
            'compañia'       => $row['compania'] ?? ($row['compañia'] ?? ''),
            'numero_sim'     => $numeroSim,
            'numero_publico' => trim((string) ($row['numero_publico'] ?? '')),
            'observaciones'  => trim((string) ($row['observaciones'] ?? '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'type'           => 'required',
            'compania'       => 'required',
            'numero_sim'     => 'required|unique:simcontrol,numero_sim',
            'numero_publico' => 'required',
            'observaciones'  => 'nullable',
        ];
    }
}
