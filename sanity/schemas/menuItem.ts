import { defineType, defineField } from 'sanity'

export default defineType({
  name: 'menuItem',
  title: 'Menu Items',
  type: 'document',
  fields: [
    defineField({ name: 'label',    title: 'Label',    type: 'string', validation: r => r.required() }),
    defineField({ name: 'location', title: 'Location', type: 'string',
      options: { list: [{ title: 'Top Navigation', value: 'nav' }, { title: 'Footer', value: 'footer' }] },
      initialValue: 'nav' }),
    defineField({ name: 'linkType', title: 'Link type', type: 'string',
      options: { list: [{ title: 'CMS Page', value: 'page' }, { title: 'Custom URL', value: 'url' }] } }),
    defineField({ name: 'page',    title: 'CMS Page', type: 'reference', to: [{ type: 'page' }],
      hidden: ({ document }) => document?.linkType !== 'page' }),
    defineField({ name: 'url',     title: 'Custom URL', type: 'url',
      hidden: ({ document }) => document?.linkType !== 'url' }),
    defineField({ name: 'newTab',  title: 'Open in new tab', type: 'boolean', initialValue: false }),
    defineField({ name: 'order',   title: 'Order', type: 'number', initialValue: 0 }),
    defineField({ name: 'active',  title: 'Active', type: 'boolean', initialValue: true }),
  ],
  preview: { select: { title: 'label', subtitle: 'location' } },
})
