<?php
include 'config.php';
session_start();
if(!isset($_SESSION['waiter_id'])){ header('location:waiter_login.php'); exit; }

// Add customer
if(isset($_POST['add_customer'])){
   $name   = mysqli_real_escape_string($conn,$_POST['customer_name']);
   $phone  = mysqli_real_escape_string($conn,$_POST['phone']);
   $people = intval($_POST['total_people']);
   $note   = mysqli_real_escape_string($conn,$_POST['note'] ?? '');
   mysqli_query($conn,"INSERT INTO `waiting_list`(customer_name,phone,total_people,note) VALUES('$name','$phone','$people','$note')");
   $message[] = 'Customer added to waiting list!';
}

// Update customer
if(isset($_POST['update_customer'])){
   $id     = intval($_POST['wl_id']);
   $name   = mysqli_real_escape_string($conn,$_POST['customer_name']);
   $phone  = mysqli_real_escape_string($conn,$_POST['phone']);
   $people = intval($_POST['total_people']);
   $note   = mysqli_real_escape_string($conn,$_POST['note'] ?? '');
   mysqli_query($conn,"UPDATE `waiting_list` SET customer_name='$name',phone='$phone',total_people='$people',note='$note' WHERE id='$id'");
   $message[] = 'Customer updated!';
}

// Delete customer
if(isset($_POST['delete_customer'])){
   $id = intval($_POST['wl_id']);
   mysqli_query($conn,"DELETE FROM `waiting_list` WHERE id='$id'");
   $message[] = 'Customer removed from waiting list!';
}

// Assign table (removes from waiting)
if(isset($_POST['assign_table'])){
   $id  = intval($_POST['wl_id']);
   $tid = intval($_POST['assign_table_id']);
   mysqli_query($conn,"UPDATE `tables` SET is_available=0 WHERE id='$tid'");
   mysqli_query($conn,"DELETE FROM `waiting_list` WHERE id='$id'");
   $message[] = 'Table assigned and customer removed from waiting list!';
}

$waiting = mysqli_query($conn,"SELECT * FROM `waiting_list` ORDER BY added_at");
$total_waiting = mysqli_num_rows($waiting);
$avail_tables  = mysqli_query($conn,"SELECT * FROM `tables` WHERE is_available=1 ORDER BY table_number");
$avail_count   = mysqli_num_rows($avail_tables);
$total_people_row = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(total_people) as t FROM `waiting_list`"));
$total_people = $total_people_row['t'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Waiting Area - DineFlow</title>
   <link rel="icon" type="image/png" href="images/favicon.png">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
   </head>
<body>
<?php include 'waiter_header.php'; ?>
<?php if(isset($message)) foreach($message as $msg) echo '<div class="message"><span>'.$msg.'</span><i class="fas fa-times" onclick="this.parentElement.remove()"></i></div>'; ?>

<section class="wl-shell">

   <div class="wl-head">
      <div class="kicker"><i class="fas fa-clock"></i> Waiting</div>
      <h1>Waiting Area</h1>
      <p>Manage guests waiting for a table — clear, fast, and simple.</p>
   </div>

   <!-- Stats boxes -->
   <div class="wl-stats">
      <div class="wl-stat">
         <div class="wl-stat-icon waiting"><i class="fas fa-users"></i></div>
         <div>
            <div class="wl-stat-val"><?php echo $total_waiting; ?></div>
            <div class="wl-stat-lbl">Customers Waiting</div>
         </div>
      </div>
      <div class="wl-stat">
         <div class="wl-stat-icon tables"><i class="fas fa-chair"></i></div>
         <div>
            <div class="wl-stat-val"><?php echo $avail_count; ?></div>
            <div class="wl-stat-lbl">Tables Available</div>
         </div>
      </div>
      <div class="wl-stat">
         <div class="wl-stat-icon people"><i class="fas fa-user-friends"></i></div>
         <div>
            <div class="wl-stat-val"><?php echo (int)$total_people; ?></div>
            <div class="wl-stat-lbl">Total People Waiting</div>
         </div>
      </div>
   </div>

   <!-- Add customer box -->
   <div class="wl-box">
      <div class="wl-box-head">
         <h2><i class="fas fa-user-plus"></i> Add Customer</h2>
      </div>
      <form method="post">
         <div class="wl-form-grid">
            <div class="wl-field">
               <label>Customer Name</label>
               <input type="text" name="customer_name" placeholder="Enter name" required>
            </div>
            <div class="wl-field">
               <label>Phone Number</label>
               <input type="text" name="phone" placeholder="Enter phone" required>
            </div>
            <div class="wl-field">
               <label>People</label>
               <input type="number" name="total_people" placeholder="Qty" min="1" required>
            </div>
            <div class="wl-field">
               <label>Note (optional)</label>
               <input type="text" name="note" placeholder="Any special note">
            </div>
            <button type="submit" name="add_customer" class="wl-btn wl-btn-primary">
               <i class="fas fa-plus"></i> Add
            </button>
         </div>
      </form>
   </div>

   <!-- Waiting list cards -->
   <h2 class="wl-section-title">Waiting List</h2>

   <?php if($total_waiting > 0): ?>
   <div class="wl-cards">
   <?php
   mysqli_data_seek($waiting, 0);
   $sr = 1;
   while($w = mysqli_fetch_assoc($waiting)):
   ?>
      <div class="wl-card">
         <div class="wl-card-top">
            <h3 class="wl-card-name">
               <?php echo htmlspecialchars($w['customer_name']); ?>
               <span class="wl-card-num">#<?php echo $sr++; ?></span>
            </h3>
            <span class="wl-timer timer-badge" data-added-at="<?php echo htmlspecialchars($w['added_at']); ?>">...</span>
         </div>

         <div class="wl-card-meta">
            <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($w['phone']); ?></span>
            <span><i class="fas fa-users"></i> <?php echo (int)$w['total_people']; ?> people</span>
         </div>

         <?php if(!empty($w['note'])): ?>
         <div class="wl-note"><i class="fas fa-sticky-note"></i> <?php echo htmlspecialchars($w['note']); ?></div>
         <?php endif; ?>

         <div class="wl-card-actions">
            <form method="post" class="flex wrap ai-c g1 f1">
               <input type="hidden" name="wl_id" value="<?php echo (int)$w['id']; ?>">
               <select name="assign_table_id" required>
                  <?php
                  $at = mysqli_query($conn,"SELECT * FROM `tables` WHERE is_available=1 ORDER BY table_number");
                  if(mysqli_num_rows($at) > 0){
                     echo '<option value="">Select table…</option>';
                     while($t = mysqli_fetch_assoc($at)){
                        echo '<option value="'.(int)$t['id'].'">Table '.$t['table_number'].' ('.$t['capacity'].' seats)</option>';
                     }
                  } else {
                     echo '<option value="">No tables available</option>';
                  }
                  ?>
               </select>
               <button type="submit" name="assign_table" class="wl-btn wl-btn-primary wl-btn-sm">
                  <i class="fas fa-check"></i> Assign
               </button>
            </form>
            <button type="button" class="wl-btn wl-btn-outline wl-btn-sm" onclick="toggleEdit(<?php echo (int)$w['id']; ?>)">
               <i class="fas fa-edit"></i> Edit
            </button>
            <form method="post" class="swal-confirm" data-msg="Remove this customer from the waiting list?">
               <input type="hidden" name="wl_id" value="<?php echo (int)$w['id']; ?>">
               <button type="submit" name="delete_customer" class="wl-btn wl-btn-danger wl-btn-sm">
                  <i class="fas fa-trash"></i>
               </button>
            </form>
         </div>

         <!-- Edit panel -->
         <div class="wl-edit-panel" id="edit-<?php echo (int)$w['id']; ?>">
            <form method="post">
               <input type="hidden" name="wl_id" value="<?php echo (int)$w['id']; ?>">
               <div class="wl-edit-grid">
                  <input type="text" name="customer_name" value="<?php echo htmlspecialchars($w['customer_name']); ?>" placeholder="Name" required>
                  <input type="text" name="phone" value="<?php echo htmlspecialchars($w['phone']); ?>" placeholder="Phone" required>
                  <input type="number" name="total_people" value="<?php echo (int)$w['total_people']; ?>" min="1" required>
               </div>
               <input type="text" name="note" value="<?php echo htmlspecialchars($w['note'] ?? ''); ?>" placeholder="Note" class="mb1">
               <button type="submit" name="update_customer" class="wl-btn wl-btn-primary wl-btn-sm">
                  <i class="fas fa-save"></i> Update
               </button>
            </form>
         </div>
      </div>
   <?php endwhile; ?>
   </div>
   <?php else: ?>
   <div class="wl-empty">
      <i class="fas fa-users"></i>
      <p>No customers waiting right now.</p>
      <p class="fs2 c-soft">Add a guest using the form above.</p>
   </div>
   <?php endif; ?>

</section>

<?php include 'footer.php'; ?>
<script>
function toggleEdit(id){
   const el = document.getElementById('edit-' + id);
   if(!el) return;
   el.classList.toggle('open');
}

// Live wait timers
function updateTimers(){
   document.querySelectorAll('.timer-badge').forEach(function(el){
      const added = el.getAttribute('data-added-at');
      if(!added) return;
      const start = new Date(added.replace(' ', 'T'));
      const now = new Date();
      let sec = Math.floor((now - start) / 1000);
      if(sec < 0) sec = 0;
      const m = Math.floor(sec / 60);
      const s = sec % 60;
      el.textContent = m + 'm ' + (s < 10 ? '0' : '') + s + 's';
   });
}
updateTimers();
setInterval(updateTimers, 1000);
</script>
</body>
</html>
