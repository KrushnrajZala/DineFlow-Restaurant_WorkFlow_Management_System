<?php
include 'config.php';
session_start();
if(isset($_SESSION['waiter_id'])){ header('location:waiter_dashboard.php'); exit; }

if(isset($_POST['submit'])){
   $email = mysqli_real_escape_string($conn, $_POST['email']);
   $pass  = mysqli_real_escape_string($conn, $_POST['password']);
   $q = mysqli_query($conn,"SELECT * FROM `waiters` WHERE email='$email' AND password='$pass'");
   if(mysqli_num_rows($q) > 0){
      $row = mysqli_fetch_assoc($q);
      $_SESSION['waiter_id']   = $row['id'];
      $_SESSION['waiter_name'] = $row['name'];
      $_SESSION['waiter_email']= $row['email'];
      mysqli_query($conn,"UPDATE `waiters` SET is_online=1 WHERE id='{$row['id']}'");
      header('location:waiter_dashboard.php'); exit;
   } else {
      $message[] = 'Incorrect email or password!';
   }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Waiter Login - DineFlow</title>
   <link rel="icon" type="image/png" href="images/favicon.png">
   <link rel="apple-touch-icon" href="images/apple-touch-icon.png">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>
<body class="auth-body auth-light">

   <div class="auth-bg-shapes" aria-hidden="true">
      <span class="shape s1"></span>
      <span class="shape s2"></span>
      <span class="shape s3"></span>
   </div>

   <div class="auth-center">
      <div class="auth-card-light">

         <!-- LOGO (Centered + No food cover) -->
         <div class="auth-mark">
            <div class="logo-wrapper">
               <img src="images/logo.png" alt="DineFlow" class="brand-mark">
            </div>
            <p class="auth-tagline">Restaurant Workflow Management System</p>
         </div>

         <h2 class="auth-heading">Welcome back</h2>
         <p class="auth-sub">Sign in to access your restaurant workspace.</p>

         <div class="auth-switch">
            <a href="admin_login.php"><i class="fas fa-shield-alt"></i> Admin</a>
            <a href="waiter_login.php" class="is-active"><i class="fas fa-user"></i> Waiter</a>
            <a href="cook_login.php"><i class="fas fa-fire"></i> Cook</a>
         </div>

         <form action="" method="post" class="auth-form">
            <div class="auth-field">
               <label for="email">Email address</label>
               <div class="auth-input-wrap">
                  <i class="fas fa-envelope"></i>
                  <input type="email" id="email" name="email" placeholder="Enter your email" required autocomplete="email">
               </div>
            </div>
            <div class="auth-field">
               <label for="password">Password</label>
               <div class="auth-input-wrap">
                  <i class="fas fa-lock"></i>
                  <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
               </div>
            </div>
            <button type="submit" name="submit" class="auth-submit">Login</button>
         </form>

         <div class="auth-divider">
            <span></span>
            <i class="fas fa-utensils"></i>
            <span></span>
         </div>
         <p class="auth-foot-note">Enjoy your shift</p>
      </div>
   </div>

<?php if(isset($message)): ?>
<script>
document.addEventListener('DOMContentLoaded', function(){
   Swal.fire({
      icon: 'error',
      title: 'Login failed',
      html: <?php echo json_encode(implode('<br>', $message)); ?>,
      confirmButtonText: 'Try Again',
      buttonsStyling: false,
      customClass: { popup: 'dineflow-swal', confirmButton: 'dineflow-swal-confirm' }
   });
});
</script>
<?php endif; ?>
<script src="js/script.js"></script>
</body>
</html>