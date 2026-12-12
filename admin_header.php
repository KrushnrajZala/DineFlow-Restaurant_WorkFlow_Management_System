<?php
//git test
if(!isset($_SESSION['admin_id'])){ header('location:admin_login.php'); exit; }
$_role = 'Admin';
$_user  = $_SESSION['admin_name'];
$_home       = 'admin_dashboard.php';
$_logout     = 'admin_logout.php';
$_nav = [
   'Main' => [
      ['admin_dashboard.php',     'tachometer-alt', 'Dashboard'],
      ['admin_table_orders.php',  'utensils',       'Table Orders'],
      ['admin_parcel_orders.php', 'box',            'Parcel Orders'],
      ['admin_tables.php',        'chair',          'Tables'],
      ['admin_waiting_list.php',  'clock',          'Waiting List'],
   ],
   'Manage' => [
      ['admin_waiters.php',   'user-tie',  'Waiters'],
      ['admin_menu.php',      'book-open', 'Menu'],
      ['admin_inventory.php', 'boxes',     'Inventory'],
   ],
   'Insights' => [
      ['admin_reports.php', 'flag',      'Reports'],
      ['admin_reviews.php', 'star',      'Reviews'],
      ['popular_menu.php',  'chart-bar', 'Popular Menu'],
   ],
   'Chat' => [
      ['table_chat.php',  'comments', 'Table Chat'],
      ['parcel_chat.php', 'box-open', 'Parcel Chat'],
   ],
];
include 'layout_top.php';
