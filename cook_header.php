<?php
if(!isset($_SESSION['cook_id'])){ header('location:cook_login.php'); exit; }
$_role = 'Cook';
$_user  = $_SESSION['cook_name'];
$_home       = 'cook_dashboard.php';
$_logout     = 'cook_logout.php';
$_nav = [
   'Kitchen' => [
      ['cook_dashboard.php', 'tachometer-alt', 'Dashboard'],
      ['cook_tables.php',    'utensils',       'Table Orders'],
      ['cook_parcel.php',    'box',            'Parcel Orders'],
      ['cook_menu.php',      'book-open',      'Menu'],
   ],
   'Chat' => [
      ['table_chat.php',  'comments', 'Table Chat'],
      ['parcel_chat.php', 'box-open', 'Parcel Chat'],
   ],
   'Insights' => [
      ['cook_report.php',  'flag',      'Report Issue'],
      ['cook_reviews.php', 'star',      'Reviews'],
      ['popular_menu.php', 'chart-bar', 'Popular Menu'],
   ],
];
include 'layout_top.php';
