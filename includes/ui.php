<?php

function empty_state(string $iconName, string $title, string $message, ?string $actionUrl = null, ?string $actionLabel = null, string $actionIcon = 'plus'): string
{
    $html = '<div class="state-box"><div class="state-icon">' . icon($iconName, 28) . '</div>'
        . '<h2>' . e($title) . '</h2><p>' . e($message) . '</p>';

    if ($actionUrl !== null && $actionLabel !== null) {
        $html .= '<a class="btn btn-gold" href="' . e($actionUrl) . '">' . icon($actionIcon) . ' ' . e($actionLabel) . '</a>';
    }

    return $html . '</div>';
}

function error_notice(string $message): string
{
    return '<div class="state-box state-error"><div class="state-icon">' . icon('alert', 28) . '</div>'
        . '<h2>Something went wrong</h2><p>' . e($message) . '</p>'
        . '<a class="btn btn-outline" href="">Try again</a></div>';
}

function nav_active(string $fragment): string
{
    return str_contains($_SERVER['SCRIPT_NAME'] ?? '', $fragment) ? 'is-active' : '';
}

function due_chip(int $daysLeft): string
{
    if ($daysLeft <= 0) {
        return '<span class="chip chip-overdue">Today</span>';
    }

    $class = $daysLeft <= 7 ? 'chip-soon' : 'chip-ok';

    return '<span class="chip ' . $class . '">In ' . $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's') . '</span>';
}

function request_status_chip(string $status): string
{
    $classes = ['pending' => 'chip-soon', 'approved' => 'chip-ok', 'rejected' => 'chip-overdue'];

    return '<span class="chip ' . ($classes[$status] ?? 'chip-ok') . '">' . e(ucfirst($status)) . '</span>';
}