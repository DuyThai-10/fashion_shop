<?php
    require_once("model/connect.php");
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }

    // Thêm vào giỏ khi có ?id= trên link
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $result = mysqli_query($conn, "SELECT id FROM products WHERE id = $id");
        if ($result && mysqli_num_rows($result) > 0) {
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]++;
            } else {
                $_SESSION['cart'][$id] = 1;
            }
        }
        // Tải lại không kèm id để bấm F5 không bị cộng thêm
        header("Location: addcart.php");
        exit;
    }

    // Xử lý cập nhật / xóa (phải làm trước khi xuất HTML)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['remove'])) {
            unset($_SESSION['cart'][(int)$_POST['remove']]);
        } elseif (isset($_POST['clear'])) {
            $_SESSION['cart'] = array();
        } elseif (isset($_POST['update'], $_POST['qty'])) {
            foreach ($_POST['qty'] as $id => $qty) {
                $id = (int)$id;
                $qty = (int)$qty;
                if (!isset($_SESSION['cart'][$id])) {
                    continue;
                }
                if ($qty > 0) {
                    $_SESSION['cart'][$id] = min($qty, 99);
                } else {
                    unset($_SESSION['cart'][$id]);
                }
            }
        }
        header("Location: addcart.php");
        exit;
    }

    // Lấy thông tin các sản phẩm trong giỏ
    $items = array();
    $total = 0;
    if (count($_SESSION['cart']) > 0) {
        $ids = implode(',', array_map('intval', array_keys($_SESSION['cart'])));
        $result = mysqli_query($conn, "SELECT id,image,name,price,saleprice FROM products WHERE id IN ($ids)");
        while ($result && $row = mysqli_fetch_assoc($result)) {
            // Cách tính giá giống detail.php
            $row['final'] = $row['saleprice'] > 0 ? $row['price'] - ($row['price'] / 100) : $row['price'];
            $row['qty'] = $_SESSION['cart'][$row['id']];
            $row['subtotal'] = $row['final'] * $row['qty'];
            $total += $row['subtotal'];
            $items[] = $row;
        }
    }
    $prd = count($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Giỏ hàng - Fashion MyLiShop</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="images/logohong.png">
    <link rel="stylesheet" href="admin/bower_components/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.0/jquery.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <script src="js/wow.js"></script>
    <script src="js/mylishop.js"></script>
    <link rel="stylesheet" href="css/animate.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include("model/header.php"); ?>

    <div class="container">
        <ul class="breadcrumb">
            <li><a href="index.php">Trang chủ</a></li>
            <li>Giỏ hàng</li>
        </ul>

        <h3 class="section-title">Giỏ hàng của bạn</h3>

        <?php if (count($items) == 0) { ?>
            <p>Giỏ hàng đang trống.</p>
            <a href="index.php" class="btn btn-primary">Tiếp tục mua sắm</a>
        <?php } else { ?>
            <form method="post" action="addcart.php">
                <!-- Nút ẩn: bấm Enter trong ô số lượng sẽ cập nhật, không xóa nhầm -->
                <button type="submit" name="update" value="1" style="position:absolute; left:-9999px;" tabindex="-1">Cập nhật</button>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Hình ảnh</th>
                                <th>Sản phẩm</th>
                                <th>Đơn giá</th>
                                <th>Số lượng</th>
                                <th>Thành tiền</th>
                                <th>Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item) { ?>
                            <tr>
                                <td><img src="<?php echo htmlspecialchars($item['image']); ?>" width="80" alt=""></td>
                                <td>
                                    <a href="detail.php?id=<?php echo $item['id']; ?>">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </a>
                                </td>
                                <td><?php echo number_format($item['final'], 0, ',', '.'); ?> đ</td>
                                <td>
                                    <input type="number" class="form-control" style="width: 80px;" min="0" max="99"
                                        name="qty[<?php echo $item['id']; ?>]" value="<?php echo $item['qty']; ?>">
                                </td>
                                <td><?php echo number_format($item['subtotal'], 0, ',', '.'); ?> đ</td>
                                <td>
                                    <button type="submit" class="btn btn-danger btn-sm" name="remove" value="<?php echo $item['id']; ?>">
                                        <i class="fa fa-trash"></i> Xóa
                                    </button>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <h4 class="text-right">Tổng cộng: <strong><?php echo number_format($total, 0, ',', '.'); ?> đ</strong></h4>

                <a href="index.php" class="btn btn-default">Tiếp tục mua sắm</a>
                <button type="submit" class="btn btn-primary" name="update" value="1">Cập nhật giỏ hàng</button>
                <button type="submit" class="btn btn-warning" name="clear" value="1">Xóa hết giỏ hàng</button>
            </form>
        <?php } ?>
    </div>

    <div class="container">
        <?php include("model/footer.php"); ?>
    </div>
</body>
</html>
