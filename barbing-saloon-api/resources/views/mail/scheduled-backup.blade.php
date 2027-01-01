@extends('mail.layouts.candycutz-luxury')

@section('title', 'CandyCutz — Database Backup Archive')

@section('content')
    <div class="summary-pill pill-success">{{ $cadenceLabel }}</div>
    <h2 class="headline">Encrypted Database Snapshot Ready</h2>
    <p class="body-text">
        A verified point-in-time backup of your CandyCutz production database was generated and authenticated for disaster recovery.
    </p>

    <div class="details-box">
        <table class="details-table" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td class="lbl" align="left">Timestamp</td>
                <td class="val" align="right">{{ $createdAtDisplay }}</td>
            </tr>
            <tr>
                <td class="lbl" align="left">Archive Filename</td>
                <td class="val" align="right" style="font-family: monospace; font-size: 12px;">{{ $filename }}</td>
            </tr>
            <tr>
                <td class="lbl" align="left">Archive Size</td>
                <td class="val" align="right">{{ $sizeFormatted }}</td>
            </tr>
            <tr>
                <td class="lbl" align="left">Encryption</td>
                <td class="val" align="right">AES-256-CBC + HMAC-SHA256 + Gzip</td>
            </tr>
            <tr>
                <td class="lbl" align="left">Database Engine</td>
                <td class="val" align="right">{{ strtoupper($driver) }} ({{ $tablesCount }} tables · {{ $usersCount }} users)</td>
            </tr>
            <tr>
                <td class="lbl" align="left">SHA-256 Checksum</td>
                <td class="val" align="right" style="font-family: monospace; font-size: 11px;">{{ $sha256 }}</td>
            </tr>
            <tr>
                <td class="lbl" align="left">Email Attachment</td>
                <td class="val" align="right">{{ $attachFile ? 'Attached to this email' : "Skipped (exceeds {$maxAttachmentMb} MB email limit)" }}</td>
            </tr>
        </table>
    </div>

    @if (! $attachFile)
        <p class="body-text" style="color: #D97706; font-size: 13px;">
            This backup archive exceeds the {{ $maxAttachmentMb }} MB attachment threshold, so the file remains safely stored on the server. Open the Backup &amp; Restore console to download it directly.
        </p>
    @endif

    <div class="details-box" style="margin-top: 16px;">
        <p class="body-text" style="margin: 0 0 8px 0; font-weight: 700;">How to Restore After a Crash</p>
        <p class="body-text" style="margin: 0; font-size: 12px; line-height: 1.6;">
            1. Download the <strong>{{ $filename }}</strong> archive from this email.<br>
            2. Sign in to <strong>Super Admin &rarr; Backup &amp; Restore</strong>.<br>
            3. Click <strong>Upload Archive</strong> and select the downloaded <code>.enc</code> file (integrity is verified automatically).<br>
            4. Click <strong>Restore</strong> on the uploaded snapshot and confirm.<br>
            <span style="color: #9CA3AF;">Keep your Railway <code>APP_KEY</code> backed up securely — it is required to decrypt <code>.enc</code> archives on a fresh server.</span>
        </p>
    </div>

    <div style="text-align: center; margin-top: 24px;">
        <a href="{{ $restorePortalUrl }}" class="btn-gold">Open Backup &amp; Restore Console</a>
    </div>
@endsection
