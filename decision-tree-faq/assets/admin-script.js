jQuery(document).ready(function($) {
    'use strict';
    
    let treeData = {
        nodes: [],
        connections: []
    };
    
    let nodeCounter = 0;
    let isDragging = false;
    let dragStartNode = null;
    
    // Initialize the builder
    initBuilder();
    
    function initBuilder() {
        bindEvents();
        loadExistingTrees();
    }
    
    function bindEvents() {
        $('#add-question').on('click', addQuestionNode);
        $('#add-answer').on('click', addAnswerNode);
        $('#save-tree').on('click', saveTree);
        
        // Node management
        $(document).on('click', '.dtf-delete-node', deleteNode);
        $(document).on('click', '.dtf-add-option', addOption);
        $(document).on('click', '.dtf-delete-option', deleteOption);
        
        // Drag and drop
        $(document).on('mousedown', '.dtf-node', startDrag);
        $(document).on('mousemove', document, handleDrag);
        $(document).on('mouseup', document, endDrag);
        
        // Tree management
        $(document).on('click', '.dtf-edit-tree', editTree);
        $(document).on('click', '.dtf-delete-tree', deleteTree);
    }
    
    function addQuestionNode() {
        const nodeId = 'node_' + (++nodeCounter);
        const node = {
            id: nodeId,
            type: 'question',
            title: 'New Question',
            text: 'Enter your question here...',
            options: [
                { text: 'Option 1', target: '' },
                { text: 'Option 2', target: '' }
            ],
            position: { x: 100, y: 100 }
        };
        
        treeData.nodes.push(node);
        renderNode(node);
    }
    
    function addAnswerNode() {
        const nodeId = 'node_' + (++nodeCounter);
        const node = {
            id: nodeId,
            type: 'answer',
            title: 'Answer',
            text: 'Enter your answer here...',
            position: { x: 300, y: 100 }
        };
        
        treeData.nodes.push(node);
        renderNode(node);
    }
    
    function renderNode(node) {
        const nodeHtml = `
            <div class="dtf-node ${node.type}" data-node-id="${node.id}" style="left: ${node.position.x}px; top: ${node.position.y}px;">
                <h4>${node.title}</h4>
                <input type="text" class="dtf-node-title" value="${node.title}" placeholder="Node title">
                <textarea class="dtf-node-text" placeholder="Node content">${node.text}</textarea>
                ${node.type === 'question' ? renderOptions(node) : ''}
                <div class="dtf-node-actions">
                    <button class="dtf-delete-node">Delete</button>
                    ${node.type === 'question' ? '<button class="dtf-add-option">Add Option</button>' : ''}
                </div>
            </div>
        `;
        
        $('#dtf-canvas').append(nodeHtml);
    }
    
    function renderOptions(node) {
        let optionsHtml = '<div class="dtf-options">';
        node.options.forEach((option, index) => {
            optionsHtml += `
                <div class="dtf-option">
                    <input type="text" class="dtf-option-text" value="${option.text}" placeholder="Option text">
                    <select class="dtf-option-target">
                        <option value="">Select target...</option>
                        ${getTargetOptions(node.id)}
                    </select>
                    <button class="dtf-delete-option">×</button>
                </div>
            `;
        });
        optionsHtml += '</div>';
        return optionsHtml;
    }
    
    function getTargetOptions(currentNodeId) {
        let options = '';
        treeData.nodes.forEach(node => {
            if (node.id !== currentNodeId) {
                options += `<option value="${node.id}">${node.title}</option>`;
            }
        });
        return options;
    }
    
    function addOption() {
        const nodeId = $(this).closest('.dtf-node').data('node-id');
        const node = treeData.nodes.find(n => n.id === nodeId);
        
        if (node) {
            node.options.push({ text: 'New Option', target: '' });
            updateNodeDisplay(node);
        }
    }
    
    function deleteOption() {
        const nodeId = $(this).closest('.dtf-node').data('node-id');
        const node = treeData.nodes.find(n => n.id === nodeId);
        const optionIndex = $(this).closest('.dtf-option').index();
        
        if (node && node.options[optionIndex]) {
            node.options.splice(optionIndex, 1);
            updateNodeDisplay(node);
        }
    }
    
    function updateNodeDisplay(node) {
        const nodeElement = $(`.dtf-node[data-node-id="${node.id}"]`);
        const optionsContainer = nodeElement.find('.dtf-options');
        optionsContainer.html(renderOptions(node));
    }
    
    function deleteNode() {
        const nodeId = $(this).closest('.dtf-node').data('node-id');
        const nodeIndex = treeData.nodes.findIndex(n => n.id === nodeId);
        
        if (nodeIndex > -1) {
            treeData.nodes.splice(nodeIndex, 1);
            // Remove connections involving this node
            treeData.connections = treeData.connections.filter(conn => 
                conn.from !== nodeId && conn.to !== nodeId
            );
            $(`.dtf-node[data-node-id="${nodeId}"]`).remove();
        }
    }
    
    function startDrag(e) {
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.tagName === 'BUTTON') {
            return;
        }
        
        isDragging = true;
        dragStartNode = $(e.currentTarget);
        dragStartNode.addClass('dragging');
        
        e.preventDefault();
    }
    
    function handleDrag(e) {
        if (!isDragging || !dragStartNode) return;
        
        const canvas = $('#dtf-canvas');
        const canvasOffset = canvas.offset();
        const x = e.pageX - canvasOffset.left;
        const y = e.pageY - canvasOffset.top;
        
        dragStartNode.css({
            left: x + 'px',
            top: y + 'px',
            position: 'absolute'
        });
    }
    
    function endDrag() {
        if (isDragging && dragStartNode) {
            isDragging = false;
            dragStartNode.removeClass('dragging');
            
            // Update node position in data
            const nodeId = dragStartNode.data('node-id');
            const node = treeData.nodes.find(n => n.id === nodeId);
            
            if (node) {
                node.position = {
                    x: parseInt(dragStartNode.css('left')),
                    y: parseInt(dragStartNode.css('top'))
                };
            }
            
            dragStartNode = null;
        }
    }
    
    function saveTree() {
        const treeName = prompt('Enter tree name:', 'My Decision Tree');
        if (!treeName) return;
        
        // Update node data from form
        updateNodeDataFromForm();
        
        $.ajax({
            url: dtf_admin_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dtf_save_tree',
                nonce: dtf_admin_ajax.nonce,
                tree_name: treeName,
                tree_data: JSON.stringify(treeData)
            },
            success: function(response) {
                if (response.success) {
                    alert('Tree saved successfully!');
                    loadExistingTrees();
                } else {
                    alert('Error saving tree: ' + response.data);
                }
            },
            error: function() {
                alert('Error saving tree');
            }
        });
    }
    
    function updateNodeDataFromForm() {
        $('.dtf-node').each(function() {
            const nodeId = $(this).data('node-id');
            const node = treeData.nodes.find(n => n.id === nodeId);
            
            if (node) {
                node.title = $(this).find('.dtf-node-title').val();
                node.text = $(this).find('.dtf-node-text').val();
                
                if (node.type === 'question') {
                    node.options = [];
                    $(this).find('.dtf-option').each(function() {
                        node.options.push({
                            text: $(this).find('.dtf-option-text').val(),
                            target: $(this).find('.dtf-option-target').val()
                        });
                    });
                }
            }
        });
    }
    
    function loadExistingTrees() {
        // This would typically load from the server
        // For now, we'll show a placeholder
        const treesHtml = `
            <div class="dtf-tree-list">
                <h3>Existing Trees</h3>
                <div class="dtf-tree-item">
                    <h4>Sample Decision Tree</h4>
                    <div class="dtf-tree-actions">
                        <button class="dtf-edit-tree">Edit</button>
                        <button class="dtf-delete-tree">Delete</button>
                    </div>
                </div>
            </div>
        `;
        
        $('#dtf-builder').append(treesHtml);
    }
    
    function editTree() {
        // Load tree data for editing
        alert('Edit functionality would load the selected tree here');
    }
    
    function deleteTree() {
        if (confirm('Are you sure you want to delete this tree?')) {
            $(this).closest('.dtf-tree-item').remove();
        }
    }
});
