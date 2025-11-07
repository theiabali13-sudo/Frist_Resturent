<?php
include 'components/connect.php';

if (!isset($_SESSION)) {
   session_start();
}

if (!isset($_SESSION['csrf_token'])) {
   $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_SESSION['user_id'])) {
   $user_id = $_SESSION['user_id'];
} else {
   $user_id = '';
   header('location:index.php');
   exit();
}

function sanitize($data){
   return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

if (isset($_POST['delete'])) {
   if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) { die("CSRF token validation failed"); }
   $cart_id = $_POST['cart_id'];
   if (filter_var($cart_id, FILTER_VALIDATE_INT)) {
      $delete_cart_item = $conn->prepare("DELETE FROM `cart` WHERE id = ? AND user_id = ?");
      $delete_cart_item->execute([$cart_id, $user_id]);
      $message[] = 'cart item deleted!';
   }
}

if (isset($_POST['delete_all'])) {
   if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) { die("CSRF token validation failed"); }
   $delete_cart_item = $conn->prepare("DELETE FROM `cart` WHERE user_id = ?");
   $delete_cart_item->execute([$user_id]);
   $message[] = 'deleted all from cart!';
}

if (isset($_POST['update_qty'])) {
   if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) { die("CSRF token validation failed"); }
   $cart_id = $_POST['cart_id'];
   $qty     = $_POST['qty'];
   if (filter_var($cart_id, FILTER_VALIDATE_INT) && filter_var($qty, FILTER_VALIDATE_INT)) {
      $update_qty = $conn->prepare("UPDATE `cart` SET quantity = ? WHERE id = ? AND user_id = ?");
      $update_qty->execute([$qty, $cart_id, $user_id]);
      $message[] = 'cart quantity updated';
   }
}

$grand_total = 0;
?>
<!DOCTYPE html>
<html lang="ar">
<head>
   <?php include 'components/header_meta.php'; ?>
   <title>سلة التسوق</title>
</head>
<body dir="rtl">

<?php include 'components/user_header.php'; ?>

<div class="heading">
   <h3>سلة التسوق</h3>
   <p><a href="index.php">الصفحة الرئيسية</a> <span> / سلة التسوق</span></p>
</div>

<!-- استخدمنا products للاستفادة من تنسيقات الشبكة والبطاقات -->
<section class="products">
   <h1 class="title">المنتجات المضافة</h1>

   <div class="box-container">
      <?php
      $select_cart = $conn->prepare("SELECT * FROM `cart` WHERE user_id = ?");
      $select_cart->execute([$user_id]);

      if ($select_cart->rowCount() > 0) {
         while ($fetch_cart = $select_cart->fetch(PDO::FETCH_ASSOC)) {
            $cart_id        = sanitize($fetch_cart['id']);
            $product_name   = sanitize($fetch_cart['name']);
            $product_price  = (float)$fetch_cart['price'];
            $product_image  = sanitize($fetch_cart['image']);
            $product_qty    = (int)$fetch_cart['quantity'];
            $sub_total      = $product_price * $product_qty;
            $grand_total   += $sub_total;
      ?>
      <div class="box">
         <!-- حذف عنصر: POST + CSRF -->
         <form action="" method="post" style="position:absolute; top:1rem; right:1rem;">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="cart_id" value="<?= $cart_id; ?>">
            <button type="submit" name="delete" class="fas fa-times" title="حذف المنتج" onclick="return confirm('هل تريد حذف هذا المنتج؟');"></button>
         </form>

         <img src="uploaded_img/<?= $product_image; ?>" alt="<?= $product_name; ?>">

         <div class="name"><?= $product_name; ?></div>

         <!-- كتلة flex: السعر يسار + تعديل الكمية يمين -->
         <div class="flex">
            <div class="price">$<?= number_format($product_price, 2); ?><span> / للقطعة</span></div>

            <form action="" method="post" class="flex" style="gap:.8rem;">
               <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
               <input type="hidden" name="cart_id" value="<?= $cart_id; ?>">
               <input type="number" min="1" max="99" name="qty" class="qty" value="<?= $product_qty; ?>">
               <button type="submit" class="fa-solid fa-pen-to-square fa-edit" name="update_qty" title="تحديث الكمية"></button>
            </form>
         </div>

         <div class="sub-total">المجموع الفرعي : <span>$<?= number_format($sub_total, 2); ?></span></div>
      </div>
      <?php
         }
      } else {
         echo '<p class="empty">سلة التسوق فارغة!</p>';
      }
      ?>
   </div>

   <?php if ($grand_total > 0) { ?>
   <div class="cart-total">
      <p>المجموع الكلي : <span>$<?= number_format($grand_total, 2); ?></span></p>

      <div class="flex-btn">
         <a href="menu.php" class="btn">مواصلة التسوق</a>
         <a href="checkout.php" class="btn">إتمام الطلب</a>

         <form action="" method="post">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
            <button type="submit" name="delete_all" value="1" class="delete-btn" onclick="return confirm('هل تريد حذف كل المنتجات من السلة؟');">حذف الكل</button>
         </form>
      </div>
   </div>
   <?php } ?>

</section>

<?php include 'components/footer.php'; ?>
</body>
</html>
