<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/partials/header.php';
?>

<body>
    <!-- Phần Dịch vụ -->
    <section id="services" class="container my-5">
        <h2 class="text-center">Dịch vụ của chúng tôi</h2>
        <p class="text-center">Glamora cung cấp nhiều dịch vụ chuyên nghiệp để mang đến trải nghiệm mua sắm tuyệt vời nhất cho bạn.</p>
        <div class="row">
            <div class="col-md-4 text-center">
                <i class="fas fa-shipping-fast fa-3x mb-3"></i>
                <h4>Giao hàng nhanh</h4>
                <p>Dịch vụ giao hàng nhanh và đáng tin cậy đến tận nơi bạn yêu cầu.</p>
            </div>
            <div class="col-md-4 text-center">
                <i class="fas fa-exchange-alt fa-3x mb-3"></i>
                <h4>Đổi trả dễ dàng</h4>
                <p>Chính sách đổi trả linh hoạt, giúp bạn yên tâm khi mua sắm.</p>
            </div>
            <div class="col-md-4 text-center">
                <i class="fas fa-headset fa-3x mb-3"></i>
                <h4>Hỗ trợ 24/7</h4>
                <p>Đội ngũ chăm sóc khách hàng luôn sẵn sàng hỗ trợ mọi lúc.</p>
            </div>
        </div>
    </section>

    <!-- Phần Lợi ích -->
    <section id="benefits" class="bg-light py-5">
        <div class="container">
            <h2 class="text-center">Lợi ích khi chọn Glamora</h2>
            <div class="row text-center">
                <div class="col-md-4">
                    <i class="fas fa-check-circle fa-3x mb-3"></i>
                    <h4>Chất lượng hàng đầu</h4>
                    <p>Cam kết sản phẩm chất lượng, đa dạng và phong cách.</p>
                </div>
                <div class="col-md-4">
                    <i class="fas fa-wallet fa-3x mb-3"></i>
                    <h4>Giá cả hợp lý</h4>
                    <p>Giá thành cạnh tranh, phù hợp với mọi khách hàng.</p>
                </div>
                <div class="col-md-4">
                    <i class="fas fa-smile-beam fa-3x mb-3"></i>
                    <h4>Đảm bảo hài lòng</h4>
                    <p>Glamora luôn đặt khách hàng là trung tâm của mọi quyết định.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Phần Câu hỏi thường gặp -->
    <section id="faq" class="container my-5">
        <h2 class="text-center">Câu hỏi thường gặp</h2>
        <div class="accordion" id="faqAccordion">
            <div class="card">
                <div class="card-header" id="faq1">
                    <h5 class="mb-0">
                        <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapse1" aria-expanded="true" aria-controls="collapse1">
                            Chính sách đổi trả của Glamora là gì?
                        </button>
                    </h5>
                </div>
                <div id="collapse1" class="collapse show" aria-labelledby="faq1" data-parent="#faqAccordion">
                    <div class="card-body">
                        Chúng tôi hỗ trợ đổi trả sản phẩm trong vòng 30 ngày nếu sản phẩm gặp lỗi hoặc không đúng với mô tả.
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header" id="faq2">
                    <h5 class="mb-0">
                        <button class="btn btn-link collapsed" type="button" data-toggle="collapse" data-target="#collapse2" aria-expanded="false" aria-controls="collapse2">
                            Có những phương thức thanh toán nào?
                        </button>
                    </h5>
                </div>
                <div id="collapse2" class="collapse" aria-labelledby="faq2" data-parent="#faqAccordion">
                    <div class="card-body">
                        Glamora chấp nhận thanh toán qua thẻ tín dụng, chuyển khoản và thanh toán khi nhận hàng.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php
    require_once __DIR__ . '/../src/partials/footer.php';
    ?>
</body>

</html>