<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-4">
            <x-filament::section>
                <x-slot name="heading">Borrow Book</x-slot>
                <x-slot name="description">Issue a book copy to a member</x-slot>

                <form wire:submit="borrow">
                    {{ $this->borrowForms }}

                    <div class="mt-4">
                        <x-filament::button type="submit" color="primary">
                            Borrow Book
                        </x-filament::button>
                    </div>
                </form>
            </x-filament::section>
        </div>

        <div class="space-y-4">
            <x-filament::section>
                <x-slot name="heading">Return Book</x-slot>
                <x-slot name="description">Process a book return and calculate fines</x-slot>

                <form wire:submit="returnBook">
                    {{ $this->returnForms }}

                    <div class="mt-4">
                        <x-filament::button type="submit" color="success">
                            Return Book
                        </x-filament::button>
                    </div>
                </form>
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
