<?php
if(!isset($_SESSION['waiter_id'])){ header('location:waiter_login.php'); exit; }
$_role = 'Waiter';
$_user  = $_SESSION['waiter_name'];
$_home       = 'waiter_dashboard.php';
$_logout     = 'waiter_logout.php';
$_nav = [
   'Main' => [
      ['waiter_dashboard.php', 'tachometer-alt', 'Dashboard'],
      ['waiter_tables.php',    'chair',          'Tables'],
      ['waiter_waiting.php',   'clock',          'Waiting'],
      ['waiter_parcel.php',    'box',            'Parcels'],
      ['waiter_menu.php',      'book-open',      'Menu'],
   ],
   'Chat' => [
      ['table_chat.php',  'comments', 'Table Chat'],
      ['parcel_chat.php', 'box-open', 'Parcel Chat'],
   ],
   'Insights' => [
      ['waiter_issue.php',   'flag',      'Report Issue'],
      ['waiter_reviews.php', 'star',      'Reviews'],
      ['popular_menu.php',   'chart-bar', 'Popular Menu'],
   ],
   'Account' => [
      ['waiter_profile.php', 'user-circle', 'Profile'],
   ],
];
include 'layout_top.php';
