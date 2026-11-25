<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Layout for the public website (Bootstrap 5 + theme assets in public/theme).
 *
 * Usage: <x-public-layout title="Athletes" :cart="true"> ... </x-public-layout>
 */
class PublicLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public bool $cart = false,
        public bool $promo = true,
    ) {}

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.public');
    }
}
