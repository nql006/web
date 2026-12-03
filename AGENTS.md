# AGENTS.md — Hướng dẫn cho AI khi làm việc với dự án này

Đọc hết file này trước khi sửa bất cứ thứ gì. Chủ dự án đã nhiều lần không hài lòng với giao diện AI tự làm ra. Mục tiêu của file này là để lần sau giao diện trông như do một designer có gu làm, không phải "giao diện mặc định của AI".

## 1. Về dự án

- Web bán source code (SRC Game, SRC Web, SRC Client, Res) của Nql. Khách chủ yếu là người Việt, phần lớn xem bằng điện thoại, nhưng **bản máy tính (PC) cũng quan trọng ngang bản điện thoại**. Không được làm đẹp bản này mà bỏ bê bản kia.
- PHP thuần, không framework, không build step. Dữ liệu lưu trong `data/products.json`, ảnh trong `uploads/`.
- File chính: `config.php` (cấu hình + hàm dùng chung), `index.php`, `product.php`, `admin.php`, `style.css`, `app.js`, `admin.js`.
- Phải chạy được trên hosting PHP thường, tải lên là chạy. Không thêm Composer, npm, hay thư viện cần cài đặt.
- Nội dung là tiếng Việt. Mọi chữ hiển thị phải đúng dấu, dùng câu thường (không VIẾT HOA TOÀN BỘ).

## 2. Quy tắc làm việc (quan trọng nhất)

1. **Không tự ý đổi phong cách.** Khi được yêu cầu sửa một chỗ, chỉ sửa chỗ đó. Không "nhân tiện" đổi màu, font, bố cục toàn trang.
2. **Khi chủ dự án nói "chưa ưng mắt", đừng đoán mò rồi đổi màu lung tung.** Hỏi lại đúng 1 câu: không ưng ở đâu (màu, chữ, bố cục, độ dày đặc, hay cảm giác chung) và xin 1 đến 3 website mẫu họ thích. Có tham khảo thật thì mới làm.
3. **Đừng bắt đầu bằng việc viết code.** Viết trước một kế hoạch ngắn: bảng màu, font, bố cục (vẽ bằng chữ), rồi mới làm.
4. **Phải nhìn kết quả thật.** Sau mỗi thay đổi giao diện: chạy `php -S localhost:8000`, chụp màn hình bằng Playwright ở **cả máy tính (1280px và 1920px) lẫn điện thoại (390px và 360px)**, tự xem lại và sửa. Không báo "xong" khi chưa xem ảnh.
5. **Không làm hỏng chức năng.** Sau khi sửa phải thử lại: lọc danh mục, ghim, đổi thứ tự, upload nhiều ảnh, ảnh bìa, popup xem ảnh, đăng nhập admin.
6. **Giữ cấu trúc dữ liệu cũ tương thích.** Không đổi tên trường trong `products.json` nếu không có hàm chuyển đổi dữ liệu cũ.
7. **Đừng thêm thứ không được yêu cầu** (animation, hiệu ứng, section mới, chữ quảng cáo). Ít mà gọn tốt hơn nhiều mà rối.

## 3. Nguyên tắc thiết kế

### Tinh thần chung
- Giao diện phải **gọn, dễ đọc, dễ bấm**. Đẹp đến từ việc căn chỉnh, khoảng trống và chữ rõ ràng, không đến từ hiệu ứng.
- Chọn **một** điểm nhấn và giữ mọi thứ còn lại yên lặng. Nếu mọi thứ đều nổi bật thì không thứ gì nổi bật.
- Trước khi giao, thử bỏ đi một thứ trang trí. Nếu bỏ mà trang vẫn dùng tốt thì để nó bị bỏ.

### Màu sắc
- Tối đa **1 màu nhấn** (dùng cho nút chính, link, trạng thái đang chọn). Còn lại là màu trung tính.
- Bảng màu gồm: nền, nền khối (card), đường viền, chữ chính, chữ phụ, màu nhấn, cộng 3 màu trạng thái (thành công, lỗi, cảnh báo). Định nghĩa hết trong `:root` của `style.css`, không viết mã màu rải rác.
- Màu danh mục có thể khác nhau nhưng chỉ dùng ở chấm nhỏ hoặc nhãn nhỏ, không tô cả khối.
- Chữ chính trên nền phải đủ tương phản (tỉ lệ ít nhất 4.5:1). Không dùng chữ xám nhạt trên nền xám.
- **Cấm:** màu tím/xanh dương-tím mặc định của AI, gradient nhiều màu, chữ gradient, ánh neon, vầng sáng (glow) quanh thẻ hoặc nút.
- Không tự đổi bảng màu trừ khi được yêu cầu. Màu hiện tại do chủ dự án duyệt, xem `:root` trong `style.css`.

### Chữ
- Tối đa **2 font**, thường 1 là đủ. Phải hỗ trợ tiếng Việt đầy đủ dấu (hiện dùng Be Vietnam Pro).
- Cỡ chữ theo thang cố định: 13, 14, 16, 18, 24, 32, 48 px. Nội dung chính 16px trở lên, không nhỏ hơn 13px.
- Độ dài dòng văn bản tối đa khoảng 65 đến 75 ký tự. Giãn dòng 1.5 đến 1.7 cho đoạn văn.
- Chỉ dùng 3 độ đậm: 400, 600, 800. Không đậm tất cả mọi thứ.
- Tên sản phẩm dài thì cắt tối đa 2 dòng, không để vỡ bố cục.

### Khoảng cách và bố cục
- Dùng thang khoảng cách: 4, 8, 12, 16, 24, 32, 48, 64 px. Không dùng số lẻ như 13px, 27px.
- Mọi thứ căn thẳng hàng theo lưới. Cùng loại phần tử thì cùng kích thước, cùng khoảng cách.
- Nội dung rộng tối đa khoảng 1160px, canh giữa, lề hai bên tối thiểu 16px trên điện thoại.
- **Thiết kế cho cả hai thiết bị, không bỏ qua bên nào.** Bắt đầu từ điện thoại (390px) để đảm bảo gọn và dễ bấm, nhưng bản máy tính (1280px, 1440px, 1920px) phải được thiết kế riêng cho tử tế, không chỉ là bản điện thoại kéo dãn ra.
  - Máy tính: tận dụng chiều ngang (lưới 3 đến 4 cột, trang chi tiết chia 2 cột ảnh và thông tin), có trạng thái rê chuột, menu xổ, popup, phím tắt (← → Esc).
  - Điện thoại: một cột hoặc lưới 2 cột, nút to dễ chạm, không phụ thuộc vào rê chuột (mọi thứ ẩn khi hover phải có cách hiện trên cảm ứng).
  - Màn hình rất rộng (1920px trở lên): nội dung vẫn giữ độ rộng tối đa và canh giữa, không để thẻ bị kéo giãn quá to.
  - Mỗi thay đổi phải được kiểm tra ở cả hai nhóm kích thước (mục 5 và 6).
- Ưu tiên trang quen thuộc, dễ đoán: thanh trên cùng, tiêu đề, danh sách, chân trang. Đừng sáng tạo bố cục lạ nếu không cần.

### Thành phần
- Chỉ dùng **tối đa 2 giá trị bo góc** trong cả trang (ví dụ 8px cho nút/ô nhập, 12px cho khối lớn).
- Bóng đổ: gần như không dùng. Thay bằng viền mảnh 1px.
- Nút bấm cao ít nhất 40px (44px trên điện thoại), chữ nói rõ việc sẽ xảy ra ("Mua qua Zalo", "Lưu thay đổi", không "Submit").
- Mọi phần tử bấm được phải có trạng thái: rê chuột, bàn phím (focus nhìn thấy rõ), đang bấm, vô hiệu hóa.
- Trạng thái rỗng và lỗi phải nói rõ chuyện gì xảy ra và làm gì tiếp, không xin lỗi dài dòng.
- Icon dùng SVG đơn giản cùng một nét. Không dùng emoji làm icon giao diện.

### Chuyển động
- Chỉ dùng chuyển động để phản hồi thao tác (mở menu, mở popup, đổi ảnh), thời lượng 150 đến 250ms.
- Không tự chạy animation khi tải trang cho từng khối. Không hiệu ứng nghiêng, nảy, xoay.
- Luôn tôn trọng `prefers-reduced-motion`.

## 4. Những dấu hiệu "giao diện AI" cần tránh

Nếu thấy mình đang làm một trong các thứ này, dừng lại và làm cách khác:

- Nền đen kèm màu tím/xanh neon hoặc xanh lá chói.
- Nền gradient, vầng sáng mờ, đốm màu mờ (blob), lớp kính mờ (glassmorphism) ở khắp nơi.
- Nền chấm hoặc lưới trang trí không mang thông tin.
- Mọi thứ đều là thẻ bo tròn giống hệt nhau, đổ bóng giống hệt nhau.
- Nhãn nhỏ viết hoa, giãn chữ, đặt trên mọi tiêu đề.
- Tiêu đề lớn có đúng một từ được tô màu hoặc in nghiêng.
- Các con số thống kê to kèm nhãn nhỏ cho đẹp mà không có nội dung thật.
- Đánh số 01, 02, 03 cho thứ không phải là các bước.
- Mũi tên "→" gắn vào mọi nút và link.
- Câu quảng cáo sáo rỗng ("Nâng tầm trải nghiệm", "Khám phá thế giới...").
- Thêm hiệu ứng khi rê chuột lên mọi thứ.

## 5. Quy trình cho mỗi lần sửa giao diện

1. Đọc `style.css` và các file PHP liên quan, hiểu cái đang có.
2. Nhắc lại yêu cầu bằng 1 đến 2 câu. Nếu mơ hồ thì hỏi 1 câu (xem mục 2.2).
3. Với thay đổi lớn: đưa kế hoạch ngắn (màu, chữ, bố cục) và chờ duyệt.
4. Sửa nhỏ, từng bước. Dùng biến trong `:root`, không viết lại cả file CSS nếu không cần.
5. Chạy thử, chụp ảnh ở 1920px, 1280px (máy tính) và 390px, 360px (điện thoại), kiểm tra: không tràn ngang, không chữ bị cắt, bấm được dễ, chữ đủ tương phản, và bản máy tính không bị trống trải hay kéo giãn.
6. Thử lại các chức năng trong mục 2.5.
7. Báo kết quả ngắn gọn: đã đổi gì, ở file nào, và nếu có điều chưa chắc thì nói rõ.

## 6. Danh sách kiểm tra trước khi giao

- [ ] Chỉ có 1 màu nhấn, không có tím/neon/gradient.
- [ ] Chỉ 1 đến 2 font, cỡ chữ theo thang, tiếng Việt đủ dấu.
- [ ] Khoảng cách theo thang, mọi thứ thẳng hàng.
- [ ] Trên điện thoại 360px và 390px không tràn ngang, "Zalo" và "Box Zalo" vẫn truy cập được.
- [ ] Trên máy tính 1280px và 1920px bố cục đẹp, tận dụng được chiều ngang, nội dung không bị kéo giãn quá to.
- [ ] Không có chức năng nào chỉ dùng được bằng rê chuột (cảm ứng vẫn dùng được) hoặc chỉ dùng được bằng chạm (máy tính vẫn dùng được).
- [ ] Nút đủ lớn, có trạng thái focus nhìn thấy.
- [ ] Ảnh nhiều kích thước khác nhau vẫn không làm lệch bố cục.
- [ ] Chức năng cũ vẫn chạy.
- [ ] Đã chụp ảnh và tự xem lại.
- [ ] Không thêm thứ không được yêu cầu.

## 7. Điều cần nhớ về chủ dự án

- Không thích giao diện "khoe công nghệ", thích gọn, rõ, dễ nhìn.
- Khách xem bằng điện thoại là chính nhưng bản máy tính không được bỏ qua.
- Muốn bỏ nút "Nhắn Facebook"; link `FB_LINK` thực chất là box Zalo.
- Đổi mật khẩu admin trong `config.php` trước khi đưa lên hosting.
