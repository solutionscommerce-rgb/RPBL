import { defineType, defineField } from 'sanity'

export const treatmentOption = defineType({
  name: 'treatmentOption', title: 'Today: Treatment Card', type: 'document',
  initialValue: { published: false },
  fields: [
    defineField({ name: 'name', title: 'Therapy name', type: 'string', validation: r => r.required() }),
    defineField({ name: 'status', type: 'string', options: { list: ['Approved', 'Awaiting / Filed', 'Clinical'], layout: 'radio' }, validation: r => r.required() }),
    defineField({ name: 'regulator', title: 'Named regulator (not a trial registry)', type: 'string', validation: r => r.required() }),
    defineField({ name: 'country', type: 'string', validation: r => r.required() }),
    defineField({ name: 'gene', title: 'Specific gene / condition, or Gene-agnostic', type: 'string', validation: r => r.required() }),
    defineField({ name: 'summary', title: 'Plain language next step', type: 'text', rows: 3, validation: r => r.required() }),
    defineField({ name: 'approvedUse', title: 'Exact approved use', type: 'text', hidden: ({ document }) => document?.status !== 'Approved', validation: r => r.custom((value, context) => context.document?.status !== 'Approved' || !!value?.trim() || 'Enter the named approved use.') }),
    defineField({ name: 'lastVerified', title: 'Date of last verification', type: 'date', validation: r => r.required().custom(v => !v || v <= new Date().toISOString().slice(0,10) || 'Verification date cannot be in the future.') }),
    defineField({ name: 'sourceUrl', title: 'Official source URL', type: 'url', validation: r => r.required().uri({ scheme: ['https'] }) }),
    defineField({ name: 'filingDate', title: 'BLA / application filing date', type: 'date', hidden: ({ document }) => document?.status !== 'Awaiting / Filed', validation: r => r.custom((v, c) => c.document?.status !== 'Awaiting / Filed' || (!!v && v <= new Date().toISOString().slice(0,10)) || 'Provide a verified filing date, not a future date.') }),
    defineField({ name: 'clientConfirmedFiling', title: 'Client supplied filing date and regulator; official source confirms filing', type: 'boolean', initialValue: false, hidden: ({ document }) => document?.status !== 'Awaiting / Filed', validation: r => r.custom((v,c) => c.document?.status !== 'Awaiting / Filed' || v === true || 'Client filing evidence is required before publication.') }),
    defineField({ name: 'published', title: 'Show on site after verification', type: 'boolean', initialValue: false }),
  ],
  preview: { select: { title: 'name', subtitle: 'status' } },
})
