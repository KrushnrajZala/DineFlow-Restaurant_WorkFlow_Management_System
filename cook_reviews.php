<?php
include 'config.php';
session_start();
if(!isset($_SESSION['cook_id'])){ header('location:cook_login.php'); exit; }

$total_reviews = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM `customer_reviews`"))['c'];
$avg_rating    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT ROUND(AVG(rating),1) as a FROM `customer_reviews`"))['a'] ?? 0;
$five_star     = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM `customer_reviews` WHERE rating=5"))['c'];
$low_rating    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM `customer_reviews` WHERE rating<=2"))['c'];

// Filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$where  = '';
if($filter == 'good')  $where = "WHERE rating >= 4";
if($filter == 'bad')   $where = "WHERE rating <= 2";
if($filter == 'today') $where = "WHERE DATE(added_at) = CURDATE()";

$reviews = mysqli_query($conn,"SELECT * FROM `customer_reviews` $where ORDER BY added_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Customer Reviews - Cook - DineFlow</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   </head>
<body>
<?php include 'cook_header.php'; ?>

<section>
   <h1 class="title"><i class="fas fa-star"></i> Customer Reviews
      <span class="ml1 fw5 fs2 c-soft">— See what customers say about your food!</span>
   </h1>

   <div class="stats-container cols-4">
      <div class="stat-box">
         <i class="fas fa-comments"></i>
         <h3><?php echo $total_reviews; ?></h3>
         <p>Total Reviews</p>
      </div>
      <div class="stat-box bc-amber">
         <i class="fas fa-star c-amber"></i>
         <h3 class="c-amber"><?php echo $avg_rating ?: 'N/A'; ?></h3>
         <p>Average Rating</p>
      </div>
      <div class="stat-box green">
         <i class="fas fa-thumbs-up"></i>
         <h3><?php echo $five_star; ?></h3>
         <p>5 Star Reviews</p>
      </div>
      <div class="stat-box red">
         <i class="fas fa-thumbs-down"></i>
         <h3><?php echo $low_rating; ?></h3>
         <p>Low Ratings (1-2★)</p>
      </div>
   </div>

   <!-- Filter -->
   <div class="filter-row">
      <span class="as-c fw6 fs2 c-mute">Filter:</span>
      <a href="?filter=all"   class="<?php echo $filter=='all'  ?'active':''; ?>">All Reviews</a>
      <a href="?filter=good"  class="<?php echo $filter=='good' ?'active':''; ?>">⭐ Good (4-5★)</a>
      <a href="?filter=bad"   class="<?php echo $filter=='bad'  ?'active':''; ?>">⚠️ Low (1-2★)</a>
      <a href="?filter=today" class="<?php echo $filter=='today'?'active':''; ?>">📅 Today</a>
   </div>

   <?php if(mysqli_num_rows($reviews) == 0): ?>
      <div class="tc c-soft fs3 pad4">
         <i class="fas fa-star empty-ico warm"></i>
         No reviews found.
      </div>
   <?php else: ?>
   <?php while($r = mysqli_fetch_assoc($reviews)):
      $card_class = $r['rating'] >= 4 ? 'good' : ($r['rating'] <= 2 ? 'bad' : '');
   ?>
   <div class="review-card <?php echo $card_class; ?>">
      <div class="stars">
         <?php for($i=1;$i<=5;$i++) echo $i<=$r['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'; ?>
         <span class="ml1 fs2 c-mute"><?php echo $r['rating']; ?>/5</span>
         <?php if($r['rating']==5): ?><span class="tag-ok ml3">🎉 Excellent!</span><?php endif; ?>
         <?php if($r['rating']<=2): ?><span class="tag-bad ml3">⚠️ Needs Improvement</span><?php endif; ?>
      </div>
      <div class="review-text">"<?php echo htmlspecialchars($r['review']); ?>"</div>
      <div class="meta">
         <span><i class="fas fa-user"></i> <strong class="c-o"><?php echo htmlspecialchars($r['customer_name']); ?></strong></span>
         <?php if($r['mobile']): ?><span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($r['mobile']); ?></span><?php endif; ?>
         <span><i class="fas fa-redo"></i>
            <?php $v=$r['visit_count']; echo $v>=10?'Regular Customer':$v.' visit(s)'; ?>
         </span>
         <span><i class="fas fa-user-tie"></i> Waiter: <?php echo htmlspecialchars($r['waiter_name']); ?></span>
         <span><i class="fas fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($r['added_at'])); ?></span>
      </div>
   </div>
   <?php endwhile; ?>
   <?php endif; ?>
</section>

<?php include 'footer.php'; ?>
</body>
</html>
