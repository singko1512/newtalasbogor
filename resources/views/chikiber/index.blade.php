<!doctype html>
<html lang="id">
  <head>
    <title>CHIKIBER DISKOMINFO - Kabupaten Bogor</title>
    <link rel="shortcut icon" href="{{ asset('chikiber-assets/images/favicon.ico') }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- Google Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700,800,900" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/4.5.6/css/ionicons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Bootstrap & Owl Carousel CSS (aset lokal folder chikiber) -->
    <link rel="stylesheet" href="{{ asset('chikiber-assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('chikiber-assets/css/owl.carousel.min.css') }}">
    <link rel="stylesheet" href="{{ asset('chikiber-assets/css/owl.theme.default.min.css') }}">

    <style>
      :root {
        --tech-bg: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #020617 100%);
        --card-bg: rgba(30, 41, 59, 0.85);
        --accent-color: #38bdf8;
        --accent-hover: #0ea5e9;
        --text-color: #f8fafc;
        --text-muted: #94a3b8;
      }

      body {
        background: var(--tech-bg);
        background-attachment: fixed;
        font-family: 'Poppins', sans-serif;
        color: var(--text-color);
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
        overflow-x: hidden;
      }

      .talas-back-bar {
        width: 100%;
        padding: 16px 15px 0;
      }

      .btn-back-portal {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(15, 23, 42, 0.72);
        border: 1px solid rgba(56, 189, 248, 0.35);
        color: var(--text-color);
        border-radius: 999px;
        padding: 8px 16px;
        font-size: 0.85rem;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.25s ease;
      }

      .btn-back-portal:hover {
        background: rgba(56, 189, 248, 0.16);
        border-color: var(--accent-color);
        color: var(--accent-color);
        text-decoration: none;
      }

      .ftco-section {
        padding: 24px 0 40px;
        width: 100%;
      }

      .work-wrap {
        background: var(--card-bg);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(56, 189, 248, 0.2);
        border-radius: 16px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
        overflow: hidden;
        margin: 15px;
      }

      .work-wrap .img {
        background-size: cover;
        background-position: center;
        min-height: 350px;
        width: 100%;
        flex: 1;
      }

      .work-wrap .text {
        flex: 1;
        color: var(--text-color);
      }

      h2 {
        color: #ffffff;
        font-weight: 800;
        letter-spacing: 1px;
        text-shadow: 0 0 20px rgba(56, 189, 248, 0.4);
      }

      .text-accent {
        color: var(--accent-color);
      }

      .btn-tech {
        background: transparent;
        border: 1px solid var(--accent-color);
        color: var(--accent-color);
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.3s ease;
        box-shadow: 0 0 10px rgba(56, 189, 248, 0.1);
      }

      .btn-tech:hover {
        background: var(--accent-color);
        color: #0f172a;
        box-shadow: 0 0 20px rgba(56, 189, 248, 0.6);
        transform: translateY(-2px);
      }

      .modal-content {
        background: #090d16;
        border: 1px solid rgba(56, 189, 248, 0.4);
        border-radius: 16px;
        color: var(--text-color);
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.8);
      }

      .modal-header {
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      }

      .close-btn-custom {
        background: transparent;
        border: none;
        color: var(--text-muted);
        font-size: 1.5rem;
        transition: color 0.2s;
      }

      .close-btn-custom:hover {
        color: var(--accent-color);
      }

      .modal-body img {
        width: 100%;
        max-height: 450px;
        object-fit: contain;
        border-radius: 8px;
        background: #020617;
      }

      .modal-caption {
        margin-top: 15px;
        text-align: center;
        color: var(--text-muted);
        font-size: 1rem;
      }

      .owl-dots {
        text-align: center;
        margin-top: 20px;
      }

      .owl-dot span {
        background: var(--text-muted) !important;
        width: 10px;
        height: 10px;
        transition: all 0.3s;
      }

      .owl-dot.active span {
        background: var(--accent-color) !important;
        width: 25px;
      }
    </style>
  </head>
  <body>
    <div class="talas-back-bar">
      <div class="container">
        <a href="{{ route('beranda') }}" class="btn-back-portal">
          <i class="fas fa-arrow-left" aria-hidden="true"></i>
          <span>Kembali ke Portal TALAS</span>
        </a>
      </div>
    </div>

    <section class="ftco-section">
      <div class="container">
        <div class="row">
          <div class="col-md-12">
            <div class="featured-carousel owl-carousel">
              @foreach ($carouselBackgrounds as $bgUrl)
                <div class="item">
                  <div class="work-wrap d-md-flex">
                    <div class="img order-md-last" style="background-image: url('{{ $bgUrl }}');"></div>
                    <div class="text text-left text-lg-right p-4 px-xl-5 d-flex align-items-center">
                      <div class="desc w-100">
                        <div class="row justify-content-end">
                          <div class="col-xl-3">
                            <a href="{{ route('chikiber.index') }}">
                              <img src="{{ asset('chikiber-assets/images/bogor.png') }}" class="img-fluid" alt="Bogor Logo">
                            </a>
                          </div>
                        </div>
                        <h2 class="mb-4">CHIKIBER<br><span class="text-accent">DISKOMINFO</span></h2>
                        <p class="h5 text-muted">Check Informasi Keamanan Siber</p>
                        <p class="h5 text-muted">Dinas Komunikasi dan Informatika</p>
                        <p class="h5 text-muted">Kabupaten Bogor</p>
                        <div class="row justify-content-end">
                          <div class="col-xl-8">
                            <p class="text-muted">Informasi penting terkait pedoman praktik yang baik untuk operasi TIK bagi seluruh pengguna tersaji dalam satu halaman.</p>
                          </div>
                        </div>
                        <p class="month-buttons">
                          @foreach ($months as $month)
                            <button type="button" class="btn btn-tech mb-2 py-2 px-3 open-modal-btn" data-month="{{ $month }}">Edisi {{ $month }}</button>
                          @endforeach
                        </p>
                        <div class="row justify-content-end">
                          <div class="col-xl-8">
                            <p class="text-muted small">Dinas Komunikasi Dan Informatika <br>Kabupaten Bogor &copy; 2025 - 2026</p>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Modal Popup Window -->
    <div class="modal fade" id="infoModal" tabindex="-1" role="dialog" aria-labelledby="infoModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title font-weight-bold" id="infoModalLabel">Detail Informasi Keamanan Siber</h5>
            <button type="button" class="close-btn-custom" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="popup-carousel owl-carousel owl-theme" id="dynamicPopupCarousel"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Scripts (aset lokal folder chikiber) -->
    <script src="{{ asset('chikiber-assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('chikiber-assets/js/popper.js') }}"></script>
    <script src="{{ asset('chikiber-assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('chikiber-assets/js/owl.carousel.min.js') }}"></script>

    <script>
      $(document).ready(function() {
        $('.featured-carousel').owlCarousel({
          loop: true,
          autoplay: true,
          autoplayTimeout: 6000,
          margin: 30,
          animateOut: 'fadeOut',
          animateIn: 'fadeIn',
          nav: false,
          dots: true,
          items: 1
        });

        const monthData = @json($monthPayload);

        const popupCarousel = $('#dynamicPopupCarousel').owlCarousel({
          loop: true,
          items: 1,
          nav: true,
          dots: true,
          navText: ["<i class='ion-ios-arrow-back'></i>", "<i class='ion-ios-arrow-forward'></i>"]
        });

        $('.open-modal-btn').on('click', function(e) {
          e.preventDefault();
          const month = $(this).data('month');
          $('#infoModalLabel').text('CHIKIBER Diskominfo - Edisi ' + month);

          const slides = monthData[month] || monthData["Januari"];
          const carouselContent = slides.map(function(slide) {
            return '<div class="item">' +
              '<img src="' + slide.img + '" alt="' + slide.title.replace(/"/g, '&quot;') + '">' +
              '<div class="modal-caption">' +
              '<h6 class="text-accent font-weight-bold">' + slide.title + '</h6>' +
              '<p class="small">' + slide.desc + '</p>' +
              '</div>' +
              '</div>';
          });

          popupCarousel.trigger('replace.owl.carousel', [carouselContent.join('')]).trigger('refresh.owl.carousel');
          $('#infoModal').modal('show');
        });
      });
    </script>
  </body>
</html>
