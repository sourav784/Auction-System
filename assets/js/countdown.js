// Countdown timer functionality
document.addEventListener('DOMContentLoaded', function() {
    const countdownElements = document.querySelectorAll('.countdown');
    
    countdownElements.forEach(function(element) {
        const endTime = element.getAttribute('data-end-time');
        const timerElement = element.querySelector('.timer');
        
        if (endTime && timerElement) {
            updateCountdown(endTime, timerElement);
            
            // Update every second
            setInterval(function() {
                updateCountdown(endTime, timerElement);
            }, 1000);
        }
    });
});

function updateCountdown(endTime, timerElement) {
    const now = new Date().getTime();
    const end = new Date(endTime).getTime();
    const distance = end - now;
    
    // If the countdown is over
    if (distance < 0) {
        timerElement.innerHTML = "Auction Ended";
        timerElement.style.color = "#dc3545";
        
        // Disable bid forms
        const bidForms = document.querySelectorAll('.bid-form');
        bidForms.forEach(function(form) {
            form.style.display = 'none';
        });
        
        // Show auction ended message
        const auctionEnded = document.querySelector('.auction-ended');
        if (auctionEnded) {
            auctionEnded.style.display = 'block';
        }
        
        return;
    }
    
    // Calculate time units
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
    // Format the countdown
    let countdownText = '';
    
    if (days > 0) {
        countdownText = days + 'd ' + hours + 'h ' + minutes + 'm ' + seconds + 's';
    } else if (hours > 0) {
        countdownText = hours + 'h ' + minutes + 'm ' + seconds + 's';
    } else if (minutes > 0) {
        countdownText = minutes + 'm ' + seconds + 's';
        timerElement.style.color = '#ff6b6b';
    } else {
        countdownText = seconds + 's';
        timerElement.style.color = '#dc3545';
    }
    
    timerElement.innerHTML = countdownText;
}

// Auto-refresh auction details page to show new bids
function autoRefreshAuctionDetails() {
    const auctionDetailPage = document.querySelector('.auction-detail');
    if (auctionDetailPage) {
        // Refresh every 30 seconds
        setTimeout(function() {
            location.reload();
        }, 30000);
    }
}

// Initialize auto-refresh if on auction details page
if (document.querySelector('.auction-detail')) {
    autoRefreshAuctionDetails();
}

// Form validation enhancements
document.addEventListener('DOMContentLoaded', function() {
    // Bid form validation
    const bidForms = document.querySelectorAll('.bid-form');
    bidForms.forEach(function(form) {
        const bidInput = form.querySelector('input[name="bid_amount"]');
        const submitBtn = form.querySelector('button[type="submit"]');
        
        if (bidInput && submitBtn) {
            bidInput.addEventListener('input', function() {
                const minBid = parseFloat(bidInput.min);
                const currentBid = parseFloat(bidInput.value);
                
                if (currentBid < minBid) {
                    bidInput.style.borderColor = '#dc3545';
                    submitBtn.disabled = true;
                    submitBtn.style.opacity = '0.6';
                } else {
                    bidInput.style.borderColor = '#28a745';
                    submitBtn.disabled = false;
                    submitBtn.style.opacity = '1';
                }
            });
        }
    });
    
    // Add smooth scrolling
    const links = document.querySelectorAll('a[href^="#"]');
    links.forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Add animation to cards on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe auction cards
    const auctionCards = document.querySelectorAll('.auction-card');
    auctionCards.forEach(function(card) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(card);
    });
});

// Utility function to format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

// Add confirmation dialogs for important actions
document.addEventListener('DOMContentLoaded', function() {
    // Add confirmation for bid submission
    const bidForms = document.querySelectorAll('.bid-form');
    bidForms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            const bidAmount = form.querySelector('input[name="bid_amount"]').value;
            const confirmMessage = `Are you sure you want to place a bid of $${bidAmount}?`;
            
            if (!confirm(confirmMessage)) {
                e.preventDefault();
            }
        });
    });
});

// Show loading states
function showLoading(element) {
    element.disabled = true;
    element.textContent = 'Loading...';
    element.style.opacity = '0.6';
}

function hideLoading(element, originalText) {
    element.disabled = false;
    element.textContent = originalText;
    element.style.opacity = '1';
}

// Add loading states to forms
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function() {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                const originalText = submitBtn.textContent;
                showLoading(submitBtn);
                
                // Reset after 3 seconds (in case of slow response)
                setTimeout(function() {
                    hideLoading(submitBtn, originalText);
                }, 3000);
            }
        });
    });
});

// Notification system
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    
    // Style the notification
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        border-radius: 5px;
        color: white;
        font-weight: bold;
        z-index: 9999;
        opacity: 0;
        transform: translateX(100%);
        transition: all 0.3s ease;
    `;
    
    // Set background color based on type
    switch(type) {
        case 'success':
            notification.style.backgroundColor = '#28a745';
            break;
        case 'error':
            notification.style.backgroundColor = '#dc3545';
            break;
        case 'warning':
            notification.style.backgroundColor = '#ffc107';
            notification.style.color = '#212529';
            break;
        default:
            notification.style.backgroundColor = '#17a2b8';
    }
    
    // Add to page
    document.body.appendChild(notification);
    
    // Show notification
    setTimeout(function() {
        notification.style.opacity = '1';
        notification.style.transform = 'translateX(0)';
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(function() {
        notification.style.opacity = '0';
        notification.style.transform = 'translateX(100%)';
        setTimeout(function() {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    
    tooltipElements.forEach(function(element) {
        element.addEventListener('mouseenter', function() {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.getAttribute('data-tooltip');
            tooltip.style.cssText = `
                position: absolute;
                background: #333;
                color: white;
                padding: 5px 10px;
                border-radius: 3px;
                font-size: 12px;
                z-index: 1000;
                white-space: nowrap;
            `;
            
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
            
            this.tooltip = tooltip;
        });
        
        element.addEventListener('mouseleave', function() {
            if (this.tooltip) {
                document.body.removeChild(this.tooltip);
                this.tooltip = null;
            }
        });
    });
});
