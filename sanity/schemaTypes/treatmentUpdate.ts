import { defineType, defineField } from 'sanity'
import { DocumentTextIcon } from '@sanity/icons/DocumentText'

export const treatmentUpdate = defineType({
  name: 'treatmentUpdate',
  title: 'Treatment / Clinical Trial Update',
  type: 'document',
  icon: DocumentTextIcon,
  fields: [
    defineField({ name: 'headline', title: 'Headline', type: 'string', validation: (r) => r.required() }),
    defineField({
      name: 'category',
      title: 'Update Category',
      type: 'string',
      options: { list: ['Approved Treatment', 'Regulatory Review', 'Phase 3 Trial', 'Phase 2/3 Trial', 'Early Trial', 'Credible RP News'] },
      validation: (r) => r.required(),
    }),
    defineField({ name: 'date', title: 'Verification Date', type: 'date', validation: (r) => r.required() }),
    defineField({ name: 'significance', title: 'Why It Matters for RP Patients', type: 'text', rows: 4, validation: (r) => r.required() }),
    defineField({ name: 'sourceLabel', title: 'Source Organisation', type: 'string', validation: (r) => r.required() }),
    defineField({ name: 'sourceUrl', title: 'Official Source URL', type: 'url', validation: (r) => r.required() }),
    defineField({ name: 'relatedEntry', title: 'Related In-App Path (optional)', type: 'string' }),
    defineField({ name: 'published', title: 'Legacy update (not used for Today treatment cards)', type: 'boolean', initialValue: false }),
  ],
})
