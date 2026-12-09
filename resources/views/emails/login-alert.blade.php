<!DOCTYPE html>
<html lang="en"><body style="font-family:Arial,Helvetica,sans-serif;color:#1F2535;line-height:1.5">
<h2 style="margin:0 0 12px">Repeated failed logins</h2>
<p>The IP address <strong>{{ $block->ip }}</strong> failed to sign in to the {{ $site['brand_name'] ?? config('app.name') }} admin <strong>{{ $failures }}</strong> times within {{ $windowMinutes }} minutes.</p>
<p>@if($block->permanent) It has been blocked until an administrator removes the block. @else It has been blocked until {{ $block->blocked_until?->format('j M Y, H:i') }} ({{ config('app.timezone') }}). @endif</p>
<table cellpadding="6" style="border-collapse:collapse;font-size:14px">
    <tr><td><strong>IP address</strong></td><td>{{ $block->ip }}</td></tr>
    @if($block->threat_score !== null)<tr><td><strong>Threat network score</strong></td><td>{{ $block->threat_score }} / 100</td></tr>@endif
    <tr><td><strong>Emails tried</strong></td><td>{{ $emails ? implode(', ', $emails) : 'none' }}</td></tr>
    <tr><td><strong>Browser</strong></td><td>{{ $userAgent ?: 'unknown' }}</td></tr>
</table>
<p>Nothing is needed from you if this was not you: the block already protects the site. If it was a colleague, open <a href="{{ route('admin.security.edit') }}">Admin &gt; Security</a> to remove the block.</p>
</body></html>
