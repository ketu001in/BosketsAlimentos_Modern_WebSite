import { defineType, defineField } from 'sanity'

export default defineType({
  name: 'announcement',
  title: 'Announcements',
  type: 'document',
  fields: [
    defineField({ name: 'title',   title: 'Title',   type: 'string', validation: r => r.required() }),
    defineField({ name: 'body',    title: 'Message', type: 'text', rows: 4 }),
    defineField({ name: 'active',  title: 'Active (visible to users)', type: 'boolean', initialValue: true }),
    defineField({ name: 'publishedAt', title: 'Publish Date', type: 'datetime' }),
  ],
  orderings: [{ title: 'Newest first', name: 'dateDesc', by: [{ field: 'publishedAt', direction: 'desc' }] }],
  preview: { select: { title: 'title', subtitle: 'publishedAt' } },
})
