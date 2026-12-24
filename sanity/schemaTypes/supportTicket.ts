import { defineType, defineField } from 'sanity'
import { EnvelopeIcon } from '@sanity/icons/Envelope'

export const supportTicket = defineType({
  name: 'supportTicket',
  title: 'Support & Contact Ticket',
  type: 'document',
  icon: EnvelopeIcon,
  fields: [
    defineField({ name: 'name', title: 'Sender Name', type: 'string', validation: (r) => r.required() }),
    defineField({ name: 'email', title: 'Sender Email', type: 'string', validation: (r) => r.required() }),
    defineField({ name: 'subject', title: 'Subject', type: 'string', validation: (r) => r.required() }),
    defineField({ name: 'message', title: 'Message', type: 'text', rows: 5, validation: (r) => r.required() }),
    defineField({
      name: 'status',
      title: 'Ticket Status',
      type: 'string',
      options: { list: ['new', 'in_progress', 'resolved'] },
      initialValue: 'new',
    }),
    defineField({ name: 'receivedAt', title: 'Received At', type: 'datetime', readOnly: true }),
  ],
  preview: {
    select: { title: 'subject', subtitle: 'email', status: 'status' },
    prepare({ title, subtitle, status }) {
      return { title, subtitle: `${status || 'new'} • ${subtitle || ''}` }
    },
  },
})
