<?php
// /views/components/pagination.php
// Reusable pagination component
// Requires: $totalPages, $currentPage
?>
<?php if($totalPages > 1): ?>
<nav aria-label="Page navigation">
    <ul class="pagination justify-content-center">
        <!-- Previous Button -->
        <li class="page-item <?php echo ($currentPage == 1) ? 'disabled' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $currentPage - 1; ?>">
                <i class="bi bi-chevron-left"></i> Previous
            </a>
        </li>
        
        <?php
        // Calculate page range to show
        $range = 2;
        $start = max(1, $currentPage - $range);
        $end = min($totalPages, $currentPage + $range);
        
        // Show first page and ellipsis if needed
        if($start > 1): ?>
            <li class="page-item">
                <a class="page-link" href="?page=1">1</a>
            </li>
            <?php if($start > 2): ?>
                <li class="page-item disabled">
                    <span class="page-link">...</span>
                </li>
            <?php endif; ?>
        <?php endif; ?>
        
        <!-- Page Numbers -->
        <?php for($i = $start; $i <= $end; $i++): ?>
            <li class="page-item <?php echo ($i == $currentPage) ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
            </li>
        <?php endfor; ?>
        
        <!-- Show last page and ellipsis if needed -->
        <?php if($end < $totalPages): ?>
            <?php if($end < $totalPages - 1): ?>
                <li class="page-item disabled">
                    <span class="page-link">...</span>
                </li>
            <?php endif; ?>
            <li class="page-item">
                <a class="page-link" href="?page=<?php echo $totalPages; ?>"><?php echo $totalPages; ?></a>
            </li>
        <?php endif; ?>
        
        <!-- Next Button -->
        <li class="page-item <?php echo ($currentPage == $totalPages) ? 'disabled' : ''; ?>">
            <a class="page-link" href="?page=<?php echo $currentPage + 1; ?>">
                Next <i class="bi bi-chevron-right"></i>
            </a>
        </li>
    </ul>
</nav>
<?php endif; ?>

<?php if($totalPages > 5): ?>
<div class="text-center mt-3">
    <form method="GET" action="" class="d-inline-flex align-items-center gap-2">
        <label for="pageJump" class="form-label mb-0">Jump to page:</label>
        <input type="number" id="pageJump" name="page" min="1" max="<?php echo $totalPages; ?>" 
               value="<?php echo $currentPage; ?>" class="form-control" style="width: 100px;">
        <button type="submit" class="btn btn-sm btn-secondary">Go</button>
    </form>
</div>
<?php endif; ?>