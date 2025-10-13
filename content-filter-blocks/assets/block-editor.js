(function() {
    'use strict';
    
    const { registerBlockType } = wp.blocks;
    const { createElement: el } = wp.element;
    const { InspectorControls } = wp.blockEditor;
    const { PanelBody, SelectControl, ToggleControl, TextControl } = wp.components;
    const { __ } = wp.i18n;
    
    registerBlockType('content-filter-blocks/filter', {
        title: __('Content Filter', 'content-filter-blocks'),
        description: __('Add a content filter form for posts', 'content-filter-blocks'),
        icon: 'filter',
        category: 'widgets',
        keywords: [
            __('filter', 'content-filter-blocks'),
            __('posts', 'content-filter-blocks'),
            __('search', 'content-filter-blocks')
        ],
        attributes: {
            postType: {
                type: 'string',
                default: 'post'
            },
            taxonomies: {
                type: 'array',
                default: []
            },
            showSearch: {
                type: 'boolean',
                default: true
            },
            showDate: {
                type: 'boolean',
                default: true
            },
            showOrder: {
                type: 'boolean',
                default: true
            },
            style: {
                type: 'string',
                default: 'default'
            }
        },
        edit: function(props) {
            const { attributes, setAttributes } = props;
            const { postType, taxonomies, showSearch, showDate, showOrder, style } = attributes;
            
            // Get available post types
            const postTypes = wp.data.select('core').getPostTypes();
            const postTypeOptions = Object.values(postTypes).map(type => ({
                label: type.name,
                value: type.slug
            }));
            
            // Get available taxonomies for selected post type
            const availableTaxonomies = wp.data.select('core').getTaxonomies({
                type: postType
            });
            const taxonomyOptions = Object.values(availableTaxonomies).map(tax => ({
                label: tax.name,
                value: tax.slug
            }));
            
            return el('div', {
                className: 'cfb-block-editor'
            }, [
                el(InspectorControls, { key: 'inspector' }, [
                    el(PanelBody, {
                        title: __('Filter Settings', 'content-filter-blocks'),
                        initialOpen: true
                    }, [
                        el(SelectControl, {
                            label: __('Post Type', 'content-filter-blocks'),
                            value: postType,
                            options: postTypeOptions,
                            onChange: (value) => setAttributes({ postType: value })
                        }),
                        el(SelectControl, {
                            label: __('Taxonomies', 'content-filter-blocks'),
                            value: taxonomies,
                            options: taxonomyOptions,
                            multiple: true,
                            onChange: (value) => setAttributes({ taxonomies: value })
                        }),
                        el(SelectControl, {
                            label: __('Style', 'content-filter-blocks'),
                            value: style,
                            options: [
                                { label: __('Default', 'content-filter-blocks'), value: 'default' },
                                { label: __('Minimal', 'content-filter-blocks'), value: 'minimal' },
                                { label: __('Card', 'content-filter-blocks'), value: 'card' }
                            ],
                            onChange: (value) => setAttributes({ style: value })
                        })
                    ]),
                    el(PanelBody, {
                        title: __('Display Options', 'content-filter-blocks'),
                        initialOpen: false
                    }, [
                        el(ToggleControl, {
                            label: __('Show Search', 'content-filter-blocks'),
                            checked: showSearch,
                            onChange: (value) => setAttributes({ showSearch: value })
                        }),
                        el(ToggleControl, {
                            label: __('Show Date Filters', 'content-filter-blocks'),
                            checked: showDate,
                            onChange: (value) => setAttributes({ showDate: value })
                        }),
                        el(ToggleControl, {
                            label: __('Show Order Options', 'content-filter-blocks'),
                            checked: showOrder,
                            onChange: (value) => setAttributes({ showOrder: value })
                        })
                    ])
                ]),
                el('div', {
                    className: 'cfb-block-preview',
                    style: {
                        padding: '20px',
                        border: '1px solid #ddd',
                        borderRadius: '4px',
                        backgroundColor: '#f9f9f9'
                    }
                }, [
                    el('h4', { key: 'title' }, __('Content Filter Preview', 'content-filter-blocks')),
                    el('p', { key: 'desc' }, __('This block will render a content filter form for:', 'content-filter-blocks') + ' ' + postType),
                    el('ul', { key: 'features' }, [
                        showSearch && el('li', { key: 'search' }, __('Search field', 'content-filter-blocks')),
                        showDate && el('li', { key: 'date' }, __('Date filters', 'content-filter-blocks')),
                        showOrder && el('li', { key: 'order' }, __('Sort options', 'content-filter-blocks')),
                        taxonomies.length > 0 && el('li', { key: 'tax' }, __('Taxonomy filters', 'content-filter-blocks'))
                    ].filter(Boolean))
                ])
            ]);
        },
        save: function() {
            // Server-side rendering
            return null;
        }
    });
    
    // Register posts display block
    registerBlockType('content-filter-blocks/posts', {
        title: __('Filtered Posts', 'content-filter-blocks'),
        description: __('Display posts that can be filtered', 'content-filter-blocks'),
        icon: 'grid-view',
        category: 'widgets',
        keywords: [
            __('posts', 'content-filter-blocks'),
            __('display', 'content-filter-blocks'),
            __('grid', 'content-filter-blocks')
        ],
        attributes: {
            postType: {
                type: 'string',
                default: 'post'
            },
            postsPerPage: {
                type: 'number',
                default: 10
            },
            template: {
                type: 'string',
                default: 'default'
            }
        },
        edit: function(props) {
            const { attributes, setAttributes } = props;
            const { postType, postsPerPage, template } = attributes;
            
            return el('div', {
                className: 'cfb-posts-block-editor'
            }, [
                el(InspectorControls, { key: 'inspector' }, [
                    el(PanelBody, {
                        title: __('Posts Settings', 'content-filter-blocks'),
                        initialOpen: true
                    }, [
                        el(SelectControl, {
                            label: __('Post Type', 'content-filter-blocks'),
                            value: postType,
                            options: [
                                { label: __('Posts', 'content-filter-blocks'), value: 'post' },
                                { label: __('Pages', 'content-filter-blocks'), value: 'page' }
                            ],
                            onChange: (value) => setAttributes({ postType: value })
                        }),
                        el(TextControl, {
                            label: __('Posts Per Page', 'content-filter-blocks'),
                            value: postsPerPage,
                            type: 'number',
                            min: 1,
                            max: 50,
                            onChange: (value) => setAttributes({ postsPerPage: parseInt(value) })
                        }),
                        el(SelectControl, {
                            label: __('Template', 'content-filter-blocks'),
                            value: template,
                            options: [
                                { label: __('Default', 'content-filter-blocks'), value: 'default' },
                                { label: __('Grid', 'content-filter-blocks'), value: 'grid' },
                                { label: __('List', 'content-filter-blocks'), value: 'list' }
                            ],
                            onChange: (value) => setAttributes({ template: value })
                        })
                    ])
                ]),
                el('div', {
                    className: 'cfb-posts-preview',
                    style: {
                        padding: '20px',
                        border: '1px solid #ddd',
                        borderRadius: '4px',
                        backgroundColor: '#f9f9f9'
                    }
                }, [
                    el('h4', { key: 'title' }, __('Posts Display Preview', 'content-filter-blocks')),
                    el('p', { key: 'desc' }, __('This block will display filtered posts in a grid layout', 'content-filter-blocks')),
                    el('div', {
                        key: 'grid',
                        style: {
                            display: 'grid',
                            gridTemplateColumns: 'repeat(3, 1fr)',
                            gap: '10px',
                            marginTop: '10px'
                        }
                    }, [
                        el('div', { key: '1', style: { height: '60px', backgroundColor: '#e0e0e0', borderRadius: '4px' } }),
                        el('div', { key: '2', style: { height: '60px', backgroundColor: '#e0e0e0', borderRadius: '4px' } }),
                        el('div', { key: '3', style: { height: '60px', backgroundColor: '#e0e0e0', borderRadius: '4px' } })
                    ])
                ])
            ]);
        },
        save: function() {
            // Server-side rendering
            return null;
        }
    });
})();
