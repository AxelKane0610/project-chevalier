
<!DOCTYPE html>
<html>
    <head>
        <title>CENTRA</title>
        <link rel="icon" type="image/png" href="{{ asset('imgs/logo.png') }}">
        <meta charset="utf-8">

        
        @vite([ 'resources/js/app.js', 'resources/css/icons/themify-icons.css', 'resources/css/app.css'])
    </head>

    <body>

    {{-- <div style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: -1; overflow: hidden;">
        <img src="{{ asset('imgs/20-10-background.png') }}" style="width: 100%; height: 100%; object-fit: cover; object-position: center;" alt="Background">
    </div> --}}

    <div class="d-flex flex-grow-1 overflow-hidden vh-100 align-items-center justify-content-center">
        <div class="container my-auto p-4" style="max-width: 1100px;">
            <div class="row align-items-stretch g-4">
                
                <div class="col-md-6 d-flex">
                    <div class="bg-white p-4 rounded shadow-sm w-100 d-flex flex-column justify-content-center">
                        <h1 class="h3 mb-2 text-dark">Welcome</h1>
                        <h2 class="h5 text-muted mb-4">Sign In</h2>

                        <form action="{{ route('login') }}" method="post" class="d-flex flex-column gap-3">
                            @csrf
                            <div>
                                <input type="text" 
                                    placeholder="Username" 
                                    class="form-control" 
                                    style="background-color: #fff; color: #000; border: 1px solid #ced4da;"
                                    name="Username" 
                                    value="{{ old('Username') }}" 
                                    required>
                            </div>
                            <div>
                                <input type="password" 
                                    placeholder="Password" 
                                    class="form-control" 
                                    style="background-color: #fff; color: #000; border: 1px solid #ced4da;"
                                    name="Password" 
                                    required>
                            </div>
                            <button type="submit" id="sign-in-btn" class="btn btn-primary w-100 mt-2">
                                Sign In
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-md-6 d-flex position-relative">

                    

                    
                    <div class="bg-white p-4 rounded shadow-sm w-100 d-flex flex-column overflow-hidden" style="min-height: 380px;">
                        <h3 class="h5 border-bottom pb-2 mb-3 text-dark">📢 Update Notice</h3>
                        
                        <!-- Danh sách thông báo -->
                        <div class="updates-list flex-grow-1 overflow-auto pe-2">
                            <div class="update-item mb-3 pb-2 border-bottom">
                                <span class="badge bg-primary mb-1">v1.3</span>
                                <small class="text-muted float-end">13/12/2026</small>
                                <h6 class="mb-1 fw-bold text-dark">Cập nhật hệ thống</h6>
                                <ul class="text-muted small mb-0 ps-3">
                                    <li>Điều chỉnh font chữ về font HPForma</li>
                                    <li>Thêm vào tính năng đồng bộ hóa lịch sử xuất kho & ticket mượn máy/part xuống excel</li>
                                    <li>Triển khai SSO cho phép đăng nhập vào CENTRA thông qua EEG</li>
                                    <li>Điều chỉnh giao diện của bảng ở tất cả hạng mục</li>
                                    <li>Triển khai thí nghiệm AI ATLAN ở subdomain</li>
                                </ul>
                                <h6 class="mb-1 fw-bold text-dark mt-2">Bug fixed</h6>
                                <ul class="text-muted small mb-0 ps-3">
                                    <li>Fix lỗi user không nhận được thông báo khi hệ thống tự cancel ticket mượn part</li>
                                    <li>Fix lỗi khi trigger chạy lại ticket Invoice Exceptional, thông tin vẫn qua Microsoft nhưng hệ thống báo lỗi</li>
                                </ul>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

        

        
        @if(session('login_error'))
            <x-common-dialog title="Đăng nhập thất bại">
                <p>Sai tài khoản hoặc mật khẩu</p>
            </x-common-dialog>

            <script>
                document.addEventListener("DOMContentLoaded", function() 
                {
                    Swal.fire({
                    title: 'Đăng nhập thất bại',
                    text: 'Sai tài khoản hoặc mật khẩu',
                    icon: 'error',
                    confirmButtonText: 'OK'
                    });
                })
                
            </script>
                

        @endif
    </body>



</html>

