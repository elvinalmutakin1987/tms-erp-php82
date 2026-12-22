$(function () {
    "use strict";

    /* ============================================================
       THEME PERSISTENCE
       Simpan & terapkan tema agar tidak berubah saat refresh/pindah halaman
       ============================================================ */

    // Terapkan tema tersimpan sedini mungkin (sebelum DOM siap)
    (function applySavedTheme() {
        var savedTheme = localStorage.getItem("theme") || "semi-dark"; // default: semi-dark
        document.documentElement.setAttribute("data-bs-theme", savedTheme);
    })();

    // Helper: set tema + simpan ke localStorage + update ikon dark-mode
    function setTheme(theme) {
        $("html").attr("data-bs-theme", theme);
        localStorage.setItem("theme", theme);

        // Sinkronkan ikon tombol dark-mode
        if (theme === "dark") {
            $(".dark-mode-icon i").attr("class", "bx bx-sun");
        } else {
            $(".dark-mode-icon i").attr("class", "bx bx-moon");
        }
    }

    // new PerfectScrollbar(".app-container"),
    // new PerfectScrollbar(".header-message-list"),
    // new PerfectScrollbar(".header-notifications-list"),

    $(".mobile-toggle-icon").on("click", function () {
        $(".wrapper").toggleClass("toggled");
    });

    /* dark mode button */
    $(".dark-mode").click(function () {
        var current = $("html").attr("data-bs-theme");
        var next = current === "dark" ? "semi-dark" : "dark";
        setTheme(next);
    });

    // Hapus handler ikon terpisah karena sudah ditangani di setTheme()
    // (kalau mau tetap terpisah, cukup comment blok di bawah ini)
    // $(".dark-mode").on("click", function () {
    //     if ($(".dark-mode-icon i").attr("class") == "bx bx-sun") {
    //         $(".dark-mode-icon i").attr("class", "bx bx-moon");
    //     } else {
    //         $(".dark-mode-icon i").attr("class", "bx bx-sun");
    //     }
    // });

    $(".mobile-toggle-menu").click(function () {
        $(".wrapper").hasClass("toggled")
            ? ($(".wrapper").removeClass("toggled"),
                $(".sidebar-wrapper").unbind("hover"))
            : ($(".wrapper").addClass("toggled"),
                $(".sidebar-wrapper").hover(
                    function () {
                        $(".wrapper").addClass("sidebar-hovered");
                    },
                    function () {
                        $(".wrapper").removeClass("sidebar-hovered");
                    }
                ));
    });

    // back to top button
    $(document).ready(function () {
        $(window).on("scroll", function () {
            $(this).scrollTop() > 300
                ? $(".back-to-top").fadeIn()
                : $(".back-to-top").fadeOut();
        });
        $(".back-to-top").on("click", function () {
            return (
                $("html, body").animate(
                    {
                        scrollTop: 0,
                    },
                    600
                ),
                !1
            );
        });
    });

    // menu
    $(function () {
        $("#menu").metisMenu();
    });

    // active
    $(function () {
        for (
            var e = window.location,
            o = $(".metismenu li a")
                .filter(function () {
                    return this.href == e;
                })
                .addClass("")
                .parent()
                .addClass("mm-active");
            o.is("li");

        )
            o = o
                .parent("")
                .addClass("mm-show")
                .parent("")
                .addClass("mm-active");
    });

    // chat process
    $(".chat-toggle-btn").on("click", function () {
        $(".chat-wrapper").toggleClass("chat-toggled");
    });
    $(".chat-toggle-btn-mobile").on("click", function () {
        $(".chat-wrapper").removeClass("chat-toggled");
    });

    // email
    $(".email-toggle-btn").on("click", function () {
        $(".email-wrapper").toggleClass("email-toggled");
    });
    $(".email-toggle-btn-mobile").on("click", function () {
        $(".email-wrapper").removeClass("email-toggled");
    });
    $(".compose-mail-btn").on("click", function () {
        $(".compose-mail-popup").show();
    });
    $(".compose-mail-close").on("click", function () {
        $(".compose-mail-popup").hide();
    });

    /* switcher */
    $("#LightTheme").on("click", function () {
        setTheme("light");
    });
    $("#DarkTheme").on("click", function () {
        setTheme("dark");
    });
    $("#SemiDarkTheme").on("click", function () {
        setTheme("semi-dark");
    });
    $("#BoderedTheme").on("click", function () {
        setTheme("bodered-theme");
    });

    $(".switcher-btn").on("click", function () {
        $(".switcher-wrapper").toggleClass("switcher-toggled");
    });
    $(".close-switcher").on("click", function () {
        $(".switcher-wrapper").removeClass("switcher-toggled");
    });
});