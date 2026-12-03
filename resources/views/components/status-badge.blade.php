@props(['status'])

{{-- Menerima enum yang punya label() dan badgeVariant(); VerificationStatus memakai label singkat. --}}
@php
  $text = method_exists($status, 'shortLabel') ? $status->shortLabel() : $status->label();
@endphp

<span {{ $attributes->class(['badge', 'badge--'.$status->badgeVariant()]) }}>{{ $text }}</span>
