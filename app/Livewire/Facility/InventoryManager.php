<?php

namespace App\Livewire\Facility;

use Livewire\Component;
use App\Models\Tenant\FacilityInventory;
use App\Models\Tenant\Facility;

class InventoryManager extends Component
{
    public array $inventory = [];
    public bool $showAddForm = false;

    // Form fields
    public string $item_type = 'drug';
    public string $item_name = '';
    public string $category = '';
    public int $quantity = 0;
    public int $minimum_stock = 5;
    public string $unit = 'units';
    public bool $is_critical = false;

    protected $rules = [
        'item_type'     => 'required|string',
        'item_name'     => 'required|string|max:255',
        'quantity'      => 'required|integer|min:0',
        'minimum_stock' => 'required|integer|min:0',
        'is_critical'   => 'boolean',
    ];

    public function mount(): void
    {
        $this->loadInventory();
    }

    public function loadInventory(): void
    {
        $facilityId = auth()->user()->facility_id;
        $this->inventory = FacilityInventory::where('facility_id', $facilityId)
            ->orderBy('item_name')
            ->get()
            ->toArray();
    }

    public function addItem(): void
    {
        $this->validate();

        FacilityInventory::create([
            'facility_id'   => auth()->user()->facility_id,
            'item_type'     => $this->item_type,
            'item_name'     => $this->item_name,
            'category'      => $this->category,
            'quantity'      => $this->quantity,
            'minimum_stock' => $this->minimum_stock,
            'unit'          => $this->unit,
            'is_critical'   => $this->is_critical,
            'is_available'  => $this->quantity > 0,
        ]);

        $this->reset(['item_type', 'item_name', 'category', 'quantity', 'minimum_stock', 'unit', 'is_critical', 'showAddForm']);
        session()->flash('message', 'Item added.');
        $this->loadInventory();
    }

    public function updateQuantity(int $itemId, int $newQuantity): void
    {
        $item = FacilityInventory::findOrFail($itemId);
        $item->update([
            'quantity'     => max(0, $newQuantity),
            'is_available' => $newQuantity > 0,
        ]);
        $this->loadInventory();
    }

    public function toggleAvailability(int $itemId): void
    {
        $item = FacilityInventory::findOrFail($itemId);
        $item->update(['is_available' => !$item->is_available]);
        $this->loadInventory();
    }

    public function render()
    {
        return view('livewire.facility.inventory-manager')->layout('layouts.app');
    }
}