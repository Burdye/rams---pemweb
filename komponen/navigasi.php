<?php

/** @param list<array{string, string, string}> $links */
function tampilkan_navigasi(array $links, string $active): void
{
    ?>
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="<?= e(rams_url('dashboard.php')) ?>">
                <img class="brand-logo" src="<?= e(rams_url('aset/gambar/logo-sistem-informasi.png')) ?>" alt="Logo Sistem Informasi Universitas Pendidikan Ganesha">
                <span>
                    <b>RAMS</b>
                    <small>Sistem Informasi Prestasi<br>Mahasiswa</small>
                </span>
            </a>

            <div class="nav-caption">MENU <?= is_media() ? 'MEDIA' : 'MAHASISWA' ?></div>
            <nav class="side-nav">
                <?php foreach ($links as [$href, $label, $icon]): ?>
                    <a class="nav-link <?= $active === $href ? 'active' : '' ?>" href="<?= e(rams_url($href)) ?>">
                        <span class="nav-icon"><?= nav_icon($icon) ?></span>
                        <?= e($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-spacer"></div>
            <a
                class="sidebar-promo"
                href="<?= e(rams_url(is_media() ? 'submissions.php?status=terkirim' : 'application_form.php')) ?>"
                aria-label="<?= is_media() ? 'Tinjau pengajuan prestasi' : 'Ajukan prestasi baru' ?>"
            >
                <div class="promo-orbit"></div>
                <span class="eyebrow">SISTEM INFORMASI</span>
                <h3><?= is_media() ? 'Tinjau Pengajuan' : 'Tambah Prestasi' ?></h3>
                <p><?= is_media()
                    ? 'Periksa pengajuan dan catat informasi publikasinya.'
                    : 'Kirim prestasi akademik atau nonakademik.' ?></p>
                <span class="promo-arrow" aria-hidden="true">↗</span>
            </a>

            <a class="nav-link logout-link" href="<?= e(rams_url('logout.php')) ?>">
                <span class="nav-icon"><?= nav_icon('logout') ?></span>
                Keluar
            </a>
        </aside>

    <?php
}
