      </main>
      <footer class="foot">
         <span>&copy; <?= date('Y') ?> DineFlow. Smart restaurant management, made simple.</span>
         <span><i class="fas fa-location-dot"></i> 123, Food Street, Near City Mall, Vadodara, Gujarat 390001</span>
         <span><i class="fas fa-phone"></i> +91 98765 43210 &middot; info@dineflow.app</span>
         <span><i class="fas fa-clock"></i> Mon-Fri 10 AM-11 PM &middot; Sat 9 AM-11:30 PM &middot; Sun 10 AM-10 PM</span>
      </footer>
   </div>
</div>

<?php
if(isset($_SESSION['waiter_id'])) include_once 'ai_widget.php';
if(isset($_SESSION['admin_id']))  include_once 'admin_ai_widget.php';
if(isset($_SESSION['cook_id']))   include_once 'cook_ai_widget.php';
?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="js/script.js"></script>
