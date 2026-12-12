<?php
// Shared page frame: sidebar + top bar. Each role header sets $_role, $_user, $_home, $_logout, $_nav first.
$_cur = basename($_SERVER['PHP_SELF']);
$_ini = strtoupper(substr($_user, 0, 1));
?>
<div class="loader"></div>
<div class="splash" id="splash">
   <img src="images/logo.png" alt="DineFlow">
   <p id="splash-text" data-welcome="Welcome back, <?= htmlspecialchars($_user) ?>">Welcome back, <?= htmlspecialchars($_user) ?></p>
   <div class="spinner"></div>
</div>

<div class="app">
   <aside class="side" id="side">
      <a href="<?= $_home ?>" class="logo"><img src="images/logo.png" alt="DineFlow"></a>
      <span class="role"><?= $_role ?></span>

      <nav class="nav">
         <?php foreach($_nav as $_grp => $_its): ?>
            <div class="nav-lbl"><?= $_grp ?></div>
            <?php foreach($_its as [$_f, $_ic, $_lb]): ?>
               <a href="<?= $_f ?>"<?= $_cur == $_f ? ' class="active"' : '' ?>><i class="fas fa-<?= $_ic ?>"></i> <?= $_lb ?></a>
            <?php endforeach; ?>
         <?php endforeach; ?>
      </nav>

      <div class="me">
         <span class="av"><?= $_ini ?></span>
         <div><b><?= htmlspecialchars($_user) ?></b><small><?= $_role ?></small></div>
         <a href="<?= $_logout ?>" class="logout-btn" data-logout title="Log out"><i class="fas fa-sign-out-alt"></i></a>
      </div>
   </aside>
   <div class="shade" data-close-menu></div>

   <div class="main">
      <header class="bar">
         <button type="button" class="menu-btn" data-open-menu aria-label="Open menu"><i class="fas fa-bars"></i></button>
         <span class="date"><?= date('l, d M Y') ?></span>
         <?php include 'notif_bell.php'; ?>
         <span class="chip-user"><span class="av"><?= $_ini ?></span><span><?= htmlspecialchars($_user) ?></span></span>
      </header>
      <main class="page">
