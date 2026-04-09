<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class EmailLayout extends Component
{
    public $title;
    public $subcopy;

    /**
     * Create a new component instance.
     */
    public function __construct($title = null, $subcopy = null)
    {
        $this->title = $title;
        $this->subcopy = $subcopy;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('layouts.email');
    }
}
