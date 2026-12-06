<?php

namespace App\Livewire;

use Livewire\Component;
use App\Services\Search\GlobalSearchService;

class GlobalSearch extends Component
{
    public string $query = '';
    public array $results = [];
    public bool $hasSearched = false;

    protected $rules = [
        'query' => 'required|string|min:2|max:200',
    ];

    public function search(): void
    {
        $this->validate();

        $this->results = app(GlobalSearchService::class)->search($this->query);
        $this->hasSearched = true;
    }

    public function updatedQuery(): void
    {
        if (strlen($this->query) >= 2) {
            $this->search();
        } else {
            $this->results = [];
            $this->hasSearched = false;
        }
    }

    public function resetSearch(): void
    {
        $this->reset(['query', 'results', 'hasSearched']);
    }

    public function render()
    {
        return view('livewire.global-search');
    }
}