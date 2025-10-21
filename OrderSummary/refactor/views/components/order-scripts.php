<?php
// /views/components/order-scripts.php
// JavaScript for order views
?>
<script type="text/javascript">
(function() {
    var allExpanded = true;
    
    window.toggleAllCards = function() {
        var collapses = document.querySelectorAll('.collapse');
        var icons = document.querySelectorAll('.collapse-icon');
        var toggleIcon = document.getElementById('toggleIcon');
        var toggleText = document.getElementById('toggleText');
        
        if (allExpanded) {
            collapses.forEach(function(collapse) {
                var bsCollapse = new bootstrap.Collapse(collapse, {toggle: false});
                bsCollapse.hide();
            });
            icons.forEach(function(icon) {
                icon.classList.add('collapsed');
            });
            toggleIcon.className = 'bi bi-arrows-expand me-1';
            toggleText.textContent = 'Expand All';
            allExpanded = false;
        } else {
            collapses.forEach(function(collapse) {
                var bsCollapse = new bootstrap.Collapse(collapse, {toggle: false});
                bsCollapse.show();
            });
            icons.forEach(function(icon) {
                icon.classList.remove('collapsed');
            });
            toggleIcon.className = 'bi bi-arrows-collapse me-1';
            toggleText.textContent = 'Collapse All';
            allExpanded = true;
        }
    };
    
    window.toggleLineItem = function(header) {
        var lineId = header.getAttribute('data-line-id');
        var content = document.getElementById(lineId);
        var icon = header.querySelector('.collapse-icon');
        
        if (content.classList.contains('show')) {
            content.classList.remove('show');
            icon.classList.add('collapsed');
        } else {
            content.classList.add('show');
            icon.classList.remove('collapsed');
        }
    };
    
    window.scrollToTop = function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    };
    
    document.addEventListener('DOMContentLoaded', function() {
        // Animate cards on load
        document.querySelectorAll('.card').forEach(function(card, index) {
            card.style.opacity = '0';
            card.style.animation = 'fadeInUp 0.6s ease-out ' + (index * 0.15) + 's forwards';
        });
        
        document.querySelectorAll('.metric-card-compact').forEach(function(card, index) {
            card.style.opacity = '0';
            card.style.animation = 'fadeInUp 0.6s ease-out ' + ((index + 4) * 0.1) + 's forwards';
        });
        
        // Add keyboard navigation for orders
        document.addEventListener('keydown', function(e) {
            // Don't navigate if user is typing in a form field
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'SELECT') {
                return;
            }
            
            <?php if(isset($adjacentOrders['prev']) && $adjacentOrders['prev']): ?>
            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                window.location.href = 'viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['prev']); ?>';
            }
            <?php endif; ?>
            
            <?php if(isset($adjacentOrders['next']) && $adjacentOrders['next']): ?>
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                window.location.href = 'viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['next']); ?>';
            }
            <?php endif; ?>
            
            // Alt+L to go to list view
            if (e.altKey && e.key === 'l') {
                e.preventDefault();
                window.location.href = 'viewOrderSummary.php';
            }
        });
    });
    
    window.addEventListener('scroll', function() {
        var scrollBtn = document.querySelector('.scroll-top-btn');
        if (scrollBtn && window.pageYOffset > 300) {
            scrollBtn.classList.add('show');
        } else if (scrollBtn) {
            scrollBtn.classList.remove('show');
        }
    });
})();
</script>