<!-- الخاص بالتواصل  -->
    <section class="checkout">

        <h1 class="title">ملخص الطلب</h1>

        <form action="" method="post">

            <div class="cart-items">
                <h3>عناصر السلة</h3>
                <?php
                $grand_total = 0;
                $select_cart = $conn->prepare("SELECT * FROM `cart` WHERE user_id = ?");
                $select_cart->execute([$user_id]);
                $total_products = $select_cart->rowCount();
                if ($total_products > 0) {
                    while ($fetch_cart = $select_cart->fetch(PDO::FETCH_ASSOC)) {
                        $grand_total += ($fetch_cart['price'] * $fetch_cart['quantity']);
                        echo '<p><span class="name">' . htmlspecialchars($fetch_cart['name'], ENT_QUOTES, 'UTF-8') . '</span><span class="price">$' . htmlspecialchars($fetch_cart['price'], ENT_QUOTES, 'UTF-8') . ' x ' . htmlspecialchars($fetch_cart['quantity'], ENT_QUOTES, 'UTF-8') . '</span></p>';
                    }
                } else {
                    echo '<p class="empty">سلة التسوق فارغة</p>';
                }
                ?>
                <p class="grand-total"><span class="name">المجموع الإجمالي:</span><span class="price">$<?= number_format($grand_total, 2); ?></span></p>
                <a href="cart.php" class="btn">عرض السلة</a>
            </div>

            <input type="hidden" name="total_products" value="<?= htmlspecialchars($total_products, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="total_price" value="<?= htmlspecialchars($grand_total, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="name" value="<?= htmlspecialchars($fetch_profile['name'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="number" value="<?= htmlspecialchars($fetch_profile['number'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="email" value="<?= htmlspecialchars($fetch_profile['email'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="address" value="<?= htmlspecialchars($fetch_profile['address'], ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo CSRF::getTokenField(); ?>

            <div class="user-info">
                <h3>المعلومات الخاصة بك</h3>
                <p><i class="fas fa-user"></i><span><?= htmlspecialchars($fetch_profile['name'], ENT_QUOTES, 'UTF-8'); ?></span></p>
                <p><i class="fas fa-phone"></i><span><?= htmlspecialchars($fetch_profile['number'], ENT_QUOTES, 'UTF-8'); ?></span></p>
                <p><i class="fas fa-envelope"></i><span><?= htmlspecialchars($fetch_profile['email'], ENT_QUOTES, 'UTF-8'); ?></span></p>
                <a href="update_profile.php" class="btn">تعديل المعلومات</a>
                <h3>عنوان التسليم الطلب</h3>
                <p><i class="fas fa-map-marker-alt"></i><span><?php echo htmlspecialchars($fetch_profile['address'] ?: 'يرجى إدخال عنوانك', ENT_QUOTES, 'UTF-8'); ?></span></p>
                <a href="update_address.php" class="btn">تحديث العنوان</a>
                <select name="method" class="box" required>
                    <option value="" disabled selected>اختار طريقة الدفع</option>
                    <option value="cash on delivery">الدفع عند الاستلام</option>
                    <option value="credit card">بطاقة إئتمان</option>
                    <option value="paytm">وان كاش</option>
                    <option value="paypal">باي بال</option>
                </select>
                <input type="submit" value="تقديم الطلب" class="btn <?php if (empty($fetch_profile['address'])) {
                                                                        echo 'disabled';
                                                                    } ?>" style="width:100%; background:var(--red); color:var(--white);" name="submit">
            </div>

        </form>

    </section>