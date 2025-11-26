<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/partials/header.php';

?>
<div class="row">
    <!-- Phần Form liên hệ -->
    <section id="contact-form" class="container my-5">
        <h2 class="text-center">Liên hệ với chúng tôi</h2>
        <p class="text-center">Nếu bạn có bất kỳ câu hỏi nào, vui lòng điền thông tin vào form dưới đây, chúng tôi sẽ phản hồi sớm nhất.</p>
        <div class="row">
            <div class="col-md-6 mx-auto">
                <form action="submit_contact.php" method="post">
                    <div class="form-group">
                        <label for="name">Họ tên</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Số điện thoại</label>
                        <input type="text" class="form-control" id="phone" name="phone">
                    </div>
                    <div class="form-group">
                        <label for="message">Nội dung</label>
                        <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Gửi tin nhắn</button>
                </form>
            </div>
        </div>
    </section>
    <div class="col-3 my-5">
        <h5>Bản đồ</h5>
        <p>
            <a href="#">
                <iframe width="250" height="250" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15729855.42909206!2d96.7382165931671!3d15.735434000981483!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31157a4d736a1e5f%3A0xb03bb0c9e2fe62be!2zVmnhu4d0IE5hbQ!5e0!3m2!1svi!2s!4v1445179448264" width="200" height="200" frameborder="0" style="border:0" scrolling="no" marginheight="0" marginwidth="0"></iframe>
                <br />
            </a>
            <br />
            <a href="#">Xem bản đồ</a>
        </p>
        <p>
            Điạ chỉ:Đường 3/2, Xuân Khánh, Ninh Kiều, Cần Thơ.

        </p>
    </div>
</div>
<?php require_once __DIR__ . '/../src/partials/footer.php';
?>
</div>
</body>

</html>