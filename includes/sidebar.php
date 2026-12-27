<?php
/** @var string $activeFile */
$menu = require APP_ROOT . '/config/menu.php';
$role = Auth::role();
?>
<aside class="sidebar" id="sidebar" aria-label="Menu utama">
    <a class="brand" href="<?= e(url('pages/dashboard.php')) ?>">
       <img class="brand-mark" src="<?= e(asset('img/logo-gudsmart.png')) ?>" alt="Logo GUDSMART" style="width:64px;height:64px;object-fit:contain;background:none;box-shadow:none;filter:drop-shadow(0 0 2px #FF8A3D) drop-shadow(0 0 6px rgba(255,138,61,.6));">
        <span class="brand-text"><strong>GUDSMART</strong><small>Kelola dengan Cerdas, Gudang Berkualitas</small></span>
    </a>

    <nav class="nav">
        <?php foreach ($menu as $group):
            if (!in_array($role, $group['roles'], true)) continue;
            $items = array_filter($group['items'], fn($i) => in_array($role, $i['roles'], true));
            if (!$items) continue;
            $isActive = false;
            foreach ($items as $i) { if (in_array($activeFile, $i['match'], true)) { $isActive = true; } }
        ?>
            <section class="nav-group<?= $isActive ? ' open has-active' : '' ?>" data-group="<?= e($group['key']) ?>">
                <button class="nav-group-head" type="button" aria-expanded="<?= $isActive ? 'true' : 'false' ?>">
                    <span><?= e($group['title']) ?></span>
                    <?= icon('chevron', 16) ?>
                </button>
                <div class="nav-group-body"><div class="nav-group-inner">
                    <?php foreach ($items as $i):
                        $on = in_array($activeFile, $i['match'], true); ?>
                        <a class="nav-item<?= $on ? ' on' : '' ?>" href="<?= e(url($i['href'])) ?>" title="<?= e($i['label']) ?>"<?= $on ? ' aria-current="page"' : '' ?>>
                            <?= icon($i['icon']) ?><span><?= e($i['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div></div>
            </section>
        <?php endforeach; ?>
    </nav>
</aside>