<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

trait ValidatesLocationHierarchy
{
    /**
     * Rules that guarantee district belongs to state, taluka to district and
     * village to taluka, not just that each ID exists.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function locationRules(): array
    {
        return [
            'state_id' => ['required', 'integer', Rule::exists('states', 'id')],
            'district_id' => [
                'required',
                'integer',
                Rule::exists('districts', 'id')->where(
                    fn ($query) => $query->where('state_id', $this->input('state_id'))
                ),
            ],
            'taluka_id' => [
                'required',
                'integer',
                Rule::exists('talukas', 'id')->where(
                    fn ($query) => $query->where('district_id', $this->input('district_id'))
                ),
            ],
            'village_id' => [
                'required',
                'integer',
                Rule::exists('villages', 'id')->where(
                    fn ($query) => $query->where('taluka_id', $this->input('taluka_id'))
                ),
            ],
        ];
    }
}
