// assets/js/main.js

document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.alert').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 500);
        }, 4000);
    });

    //PROFILE PHOTO PREVIEW before upload
    const photoInput = document.getElementById('profile_photo_input');
    const photoPreview = document.getElementById('profile_photo_preview');
    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;

            // Validate size (2MB)
            if (file.size > 2 * 1024 * 1024) {
                alert('File too large! Maximum size is 2MB.');
                this.value = '';
                return;
            }

            // Validate type
            const allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowed.includes(file.type)) {
                alert('Invalid file type! Only JPG, PNG, GIF, WEBP allowed.');
                this.value = '';
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = function (e) {
                photoPreview.src = e.target.result;
                photoPreview.style.display = 'block';
                document.getElementById('photo_placeholder').style.display = 'none';
            };
            reader.readAsDataURL(file);
        });
    }

    //CONFIRM DELETE on all delete buttons
    document.querySelectorAll('a.btn-danger, button.btn-danger').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            // Skip if already has onclick confirm
            if (this.getAttribute('onclick')) return;
            if (!confirm('Are you sure you want to delete this? This cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    //ACTIVE SIDEBAR LINK highlight based on current URL 
    const currentPath = window.location.pathname;
    document.querySelectorAll('.sidebar-nav a').forEach(function (link) {
        if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href').split('?')[0])) {
            link.classList.add('active');
        }
    });

    //AUTO-SUBMIT search form on select change 
    document.querySelectorAll('.search-bar select').forEach(function (sel) {
        sel.addEventListener('change', function () {
            this.closest('form').submit();
        });
    });

    //DISABLE submit button after click to prevent double submit 
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            const submitBtns = form.querySelectorAll('button[type="submit"]');
            submitBtns.forEach(function (btn) {
                setTimeout(function () {
                    btn.disabled = true;
                    btn.textContent = 'Processing...';
                }, 10);
            });
        });
    });

});