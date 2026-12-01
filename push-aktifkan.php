<?php
/**
 * Kotak ajakan mengaktifkan notifikasi di HP.
 * Dipakai di halaman notifikasi desktop dan mobile.
 * Skripnya ada di push-client.js (atribut data-skaju-push-*).
 */
?>
<div class="skaju-push-box" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap; background:#eff6ff; border:1px solid #d7e5fb; border-radius:12px; padding:12px 14px; margin:0 0 14px;">
    <div style="flex:1; min-width:170px;">
        <div style="font-weight:700; font-size:13px; color:#1e3a5f;">Notifikasi di HP</div>
        <div style="font-size:12px; color:#64748b; margin-top:2px;">
            Status: <span data-skaju-push-status>memeriksa...</span>
        </div>
    </div>
    <button type="button" data-skaju-push-aktifkan style="border:0; background:#2563eb; color:#ffffff; font-weight:700; font-size:12.5px; padding:10px 14px; border-radius:10px; cursor:pointer; min-height:40px;">
        Aktifkan Notifikasi
    </button>
</div>
