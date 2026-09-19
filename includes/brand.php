<?php
declare(strict_types=1);

/** The one TrueMark wordmark used by every portal and public page. */
function truemark_brand(string $class, string $href, string $subtitle = ''): string {
    $caption = $subtitle === '' ? '' : '<small>'.e($subtitle).'</small>';
    return '<a class="'.e($class).'" href="'.e($href).'"><span>TRUE</span> MARK'.$caption.'</a>';
}
