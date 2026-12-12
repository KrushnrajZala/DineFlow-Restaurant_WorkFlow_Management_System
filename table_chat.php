<?php
include 'config.php';
session_start();

if(isset($_SESSION['admin_id'])){
   $role = 'admin'; $uid = $_SESSION['admin_id']; $uname = $_SESSION['admin_name'];
} elseif(isset($_SESSION['waiter_id'])){
   $role = 'waiter'; $uid = $_SESSION['waiter_id']; $uname = $_SESSION['waiter_name'];
} elseif(isset($_SESSION['cook_id'])){
   $role = 'cook'; $uid = $_SESSION['cook_id']; $uname = $_SESSION['cook_name'];
} else {
   header('location:index.php'); exit;
}

$tables = mysqli_query($conn,"SELECT * FROM `tables` ORDER BY table_number ASC");
$total_rows = mysqli_num_rows($tables);
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Table Chat - DineFlow</title>
   <link rel="icon" type="image/png" href="images/favicon.png">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime(__DIR__.'/css/style.css'); ?>">
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<?php
if($role=='admin') include 'admin_header.php';
elseif($role=='waiter') include 'waiter_header.php';
else include 'cook_header.php';
?>

<section>
   <div class="chat-app" id="chatApp">

      <!-- LEFT: conversation -->
      <div class="chat-pane" id="chatPane">
         <div class="chat-empty">
            <i class="fas fa-comments"></i>
            <h3>Select a table</h3>
            <p>Choose a table from the list to read and send messages.</p>
         </div>

         <div class="chat-live">
            <div class="chat-top">
               <button type="button" class="chat-back" onclick="closeChat()" aria-label="Back"><i class="fas fa-arrow-left"></i></button>
               <span class="chat-avatar" id="chatAvatar"></span>
               <div class="chat-title"><b id="chatName"></b><small id="chatSub"></small></div>
               <button type="button" class="chat-order-btn" id="chatOrderBtn" onclick="toggleChatOrder()"><i class="fas fa-utensils"></i> <span>Order</span></button>
            </div>
            <div class="chat-order" id="chatOrder"></div>
            <div class="chat-messages" id="chatMsgs"></div>
            <div class="chat-input-area">
               <input type="text" id="chatInput" placeholder="Type a message…" autocomplete="off">
               <button type="button" onclick="sendChat()" aria-label="Send"><i class="fas fa-paper-plane"></i></button>
            </div>
         </div>
      </div>

      <!-- RIGHT: table list -->
      <aside class="chat-list">
         <div class="chat-list-head">
            <h3>Tables <span><?php echo $total_rows; ?> total</span></h3>
            <div class="chat-search"><i class="fas fa-search"></i><input type="text" id="chatSearch" placeholder="Search table…" autocomplete="off"></div>
         </div>
         <div class="chat-items">
         <?php while($tb = mysqli_fetch_assoc($tables)):
            $ref  = (int)$tb['id'];
            $tnum = (int)$tb['table_number'];
            $free = (int)$tb['is_available'];
            $busy = !$free;
            $orders = mysqli_query($conn,"SELECT * FROM `table_orders` WHERE table_id='$ref' ORDER BY added_at");
            $cnt = mysqli_num_rows($orders);
            $tr = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(price*quantity) as t FROM `table_orders` WHERE table_id='$ref'"));
            $total = $tr['t'] ?? 0;
            $status = $free ? 'Available' : 'Occupied';
            $lm = mysqli_fetch_assoc(mysqli_query($conn,"SELECT message, created_at FROM `chats` WHERE type='table' AND ref_id='$ref' ORDER BY created_at DESC LIMIT 1"));
            $last_msg  = $lm ? htmlspecialchars($lm['message']) : 'No messages yet';
            $last_time = $lm ? date('h:i A', strtotime($lm['created_at'])) : '';
         ?>
            <button type="button" class="chat-item<?php echo $busy ? ' busy' : ''; ?>" data-id="<?php echo $ref; ?>"
                    data-name="<?php echo 'Table '.$tnum; ?>" data-short="<?php echo $tnum; ?>" data-sub="<?php echo $status; ?>"
                    data-search="<?php echo 'table '.$tnum.' '.strtolower($status); ?>" onclick="openChat(<?php echo $ref; ?>)">
               <span class="chat-avatar"><?php echo $tnum; ?></span>
               <span class="ci-main">
                  <span class="ci-row"><b><?php echo 'Table '.$tnum; ?></b><small><?php echo $last_time; ?></small></span>
                  <span class="ci-last"><?php echo $last_msg; ?></span>
                  <span class="ci-meta"><span class="badge <?php echo $free?'success':'warning'; ?>"><?php echo $status; ?></span> · <?php echo $cnt; ?> items · <strong>₹<?php echo number_format($total,2); ?></strong></span>
               </span>
            </button>
            <div class="chat-store" id="store-<?php echo $ref; ?>">
               <h4><i class="fas fa-utensils"></i> Order items</h4>
               <?php if($cnt > 0):
                  mysqli_data_seek($orders, 0);
                  while($o = mysqli_fetch_assoc($orders)): ?>
               <div class="item-row">
                  <span class="item-name"><?php echo htmlspecialchars($o['item_name']); ?> ×<?php echo (int)$o['quantity']; ?></span>
                  <span class="badge status-<?php echo $o['status']; ?>"><?php echo ucfirst($o['status']); ?></span>
                  <span class="item-price">₹<?php echo number_format($o['price']*$o['quantity'],2); ?></span>
               </div>
               <?php endwhile; ?>
               <div class="chat-total"><span>Total</span><span>₹<?php echo number_format($total,2); ?></span></div>
               <?php else: ?>
               <p class="och-empty">No items on this table</p>
               <?php endif; ?>
            </div>
         <?php endwhile; ?>
            <div class="chat-none" id="chatNone" style="display:<?php echo $total_rows ? 'none' : 'block'; ?>">No table found</div>
         </div>
      </aside>
   </div>
</section>

<?php include 'footer.php'; ?>
<script>
window.CHAT = { type: 'table', role: '<?php echo $role; ?>', uid: '<?php echo $uid; ?>', name: <?php echo json_encode($uname); ?> };
</script>
<script src="js/chat.js?v=<?php echo filemtime(__DIR__.'/js/chat.js'); ?>"></script>
</body>
</html>
