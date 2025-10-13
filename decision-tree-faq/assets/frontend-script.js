jQuery(document).ready(function($) {
    'use strict';
    
    let currentStep = 0;
    let stepHistory = [];
    let treeData = null;
    
    // Initialize decision trees on page load
    $('.dtf-tree-container').each(function() {
        initTree($(this));
    });
    
    function initTree($container) {
        const treeId = $container.data('tree-id');
        if (!treeId) return;
        
        // Load tree data
        loadTreeData(treeId, function(data) {
            if (data) {
                treeData = data;
                renderTree($container);
            } else {
                showError($container, 'Tree not found or failed to load.');
            }
        });
        
        // Bind events
        bindTreeEvents($container);
    }
    
    function loadTreeData(treeId, callback) {
        $.ajax({
            url: dtf_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dtf_get_tree',
                nonce: dtf_ajax.nonce,
                tree_id: treeId
            },
            success: function(response) {
                if (response.success) {
                    callback(response.data);
                } else {
                    callback(null);
                }
            },
            error: function() {
                callback(null);
            }
        });
    }
    
    function renderTree($container) {
        if (!treeData || !treeData.nodes || treeData.nodes.length === 0) {
            showError($container, 'No tree data available.');
            return;
        }
        
        // Find start node (first question or first node)
        const startNode = treeData.nodes.find(node => node.type === 'question') || treeData.nodes[0];
        if (!startNode) {
            showError($container, 'No valid starting point found.');
            return;
        }
        
        currentStep = 0;
        stepHistory = [startNode.id];
        renderStep($container, startNode);
    }
    
    function renderStep($container, node) {
        const $content = $container.find('.dtf-tree-content');
        const $navigation = $container.find('.dtf-navigation');
        
        if (node.type === 'question') {
            renderQuestion($content, node);
        } else if (node.type === 'answer') {
            renderAnswer($content, node);
        }
        
        // Update navigation
        updateNavigation($navigation);
    }
    
    function renderQuestion($content, node) {
        let optionsHtml = '';
        if (node.options && node.options.length > 0) {
            node.options.forEach((option, index) => {
                optionsHtml += `
                    <button class="dtf-option-btn" data-target="${option.target}" data-option-text="${option.text}">
                        ${option.text}
                    </button>
                `;
            });
        }
        
        const questionHtml = `
            <div class="dtf-question active" data-step="${currentStep}">
                <h4>${node.title}</h4>
                <p>${node.text}</p>
                <div class="dtf-options">
                    ${optionsHtml}
                </div>
            </div>
        `;
        
        $content.html(questionHtml);
    }
    
    function renderAnswer($content, node) {
        const answerHtml = `
            <div class="dtf-answer">
                <h4>${node.title}</h4>
                <p>${node.text}</p>
            </div>
        `;
        
        $content.html(answerHtml);
    }
    
    function updateNavigation($navigation) {
        const $backBtn = $navigation.find('.dtf-back-btn');
        
        if (stepHistory.length > 1) {
            $backBtn.show();
        } else {
            $backBtn.hide();
        }
        
        // Update progress if needed
        updateProgress($navigation);
    }
    
    function updateProgress($navigation) {
        const totalSteps = treeData ? treeData.nodes.length : 1;
        const progress = Math.min((currentStep + 1) / totalSteps * 100, 100);
        
        let $progress = $navigation.find('.dtf-progress');
        if ($progress.length === 0) {
            $progress = $('<div class="dtf-progress"><div class="dtf-progress-bar"><div class="dtf-progress-fill"></div></div></div>');
            $navigation.append($progress);
        }
        
        $progress.find('.dtf-progress-fill').css('width', progress + '%');
    }
    
    function bindTreeEvents($container) {
        // Option button clicks
        $container.on('click', '.dtf-option-btn', function() {
            const targetId = $(this).data('target');
            const optionText = $(this).data('option-text');
            
            if (targetId) {
                navigateToNode($container, targetId, optionText);
            } else {
                showError($container, 'No target specified for this option.');
            }
        });
        
        // Back button
        $container.on('click', '.dtf-back-btn', function() {
            goBack($container);
        });
    }
    
    function navigateToNode($container, targetId, optionText) {
        const targetNode = treeData.nodes.find(node => node.id === targetId);
        if (!targetNode) {
            showError($container, 'Target node not found.');
            return;
        }
        
        // Add to history
        stepHistory.push(targetId);
        currentStep++;
        
        // Render the target node
        renderStep($container, targetNode);
        
        // Scroll to top of container
        $container[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    
    function goBack($container) {
        if (stepHistory.length > 1) {
            stepHistory.pop(); // Remove current step
            const previousNodeId = stepHistory[stepHistory.length - 1];
            const previousNode = treeData.nodes.find(node => node.id === previousNodeId);
            
            if (previousNode) {
                currentStep = Math.max(0, currentStep - 1);
                renderStep($container, previousNode);
            }
        }
    }
    
    function showError($container, message) {
        const errorHtml = `
            <div class="dtf-error">
                <strong>Error:</strong> ${message}
            </div>
        `;
        $container.find('.dtf-tree-content').html(errorHtml);
    }
    
    function showLoading($container) {
        const loadingHtml = `
            <div class="dtf-loading">
                Loading decision tree...
            </div>
        `;
        $container.find('.dtf-tree-content').html(loadingHtml);
    }
    
    // Public API for external integration
    window.DTF = {
        navigateToNode: function(containerId, nodeId) {
            const $container = $('#' + containerId);
            if ($container.length) {
                navigateToNode($container, nodeId, '');
            }
        },
        
        getCurrentStep: function() {
            return currentStep;
        },
        
        getStepHistory: function() {
            return stepHistory.slice();
        },
        
        resetTree: function(containerId) {
            const $container = $('#' + containerId);
            if ($container.length && treeData) {
                currentStep = 0;
                stepHistory = [];
                renderTree($container);
            }
        }
    };
});
