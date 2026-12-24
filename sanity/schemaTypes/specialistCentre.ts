import { defineType, defineField, defineArrayMember } from 'sanity'
import { HospitalIcon } from '@sanity/icons/Hospital'

export const specialistCentre = defineType({
  name: 'specialistCentre',
  title: 'RP / IRD Specialist Centre',
  type: 'document',
  icon: HospitalIcon,
  fields: [
    defineField({ name: 'organizationName', title: 'Hospital / Clinic Name', type: 'string', validation: (r) => r.required() }),
    defineField({ name: 'slug', title: 'URL Slug', type: 'slug', options: { source: 'organizationName', maxLength: 90 }, validation: (r) => r.required() }),
    defineField({ name: 'country', title: 'Country', type: 'string', validation: (r) => r.required() }),
    defineField({ name: 'city', title: 'City', type: 'string' }),
    defineField({ name: 'region', title: 'Region', type: 'string', options: { list: ['North America', 'South America', 'Europe', 'Asia', 'Middle East', 'Africa', 'Oceania', 'International'] } }),
    defineField({
      name: 'providerGroup',
      title: 'Directory Category',
      type: 'string',
      options: {
        list: [
          'Medical & Clinical Specialists',
          'Clinical care or genetics',
          'RP/IRD patient organization',
          'Rehabilitation, referral or advocacy',
          'Products and accessible services',
          'Funding, loans or benefits',
          'Research centre',
          'Other support',
        ],
      },
      validation: (r) => r.required(),
    }),
    defineField({ name: 'rpSpecialistVerified', title: 'Verified RP / IRD Expertise', type: 'boolean', initialValue: false }),
    defineField({
      name: 'namedSpecialists',
      title: 'Named RP / IRD Specialists',
      type: 'array',
      of: [
        defineArrayMember({
          type: 'object',
          fields: [
            defineField({ name: 'name', title: 'Specialist Name & Credentials', type: 'string', validation: (r) => r.required() }),
            defineField({ name: 'clinic', title: 'Clinic / Department', type: 'string' }),
            defineField({ name: 'contact', title: 'Contact Line / Email', type: 'string' }),
            defineField({ name: 'source', title: 'Official Source URL', type: 'url' }),
            defineField({ name: 'lastChecked', title: 'Last Checked Date', type: 'date' }),
          ],
        }),
      ],
    }),
    defineField({ name: 'services', title: 'Services & Notes', type: 'text', rows: 3 }),
    defineField({ name: 'publicPhone', title: 'Public Phone', type: 'string' }),
    defineField({ name: 'publicEmail', title: 'Public Email', type: 'string' }),
    defineField({ name: 'publicAddress', title: 'Street Address', type: 'text', rows: 2 }),
    defineField({ name: 'website', title: 'Official Website', type: 'url' }),
    defineField({ name: 'primarySourceUrl', title: 'Verification Source URL', type: 'url', validation: (r) => r.required() }),
    defineField({ name: 'checkedDate', title: 'Last Verified Date', type: 'date', validation: (r) => r.required() }),
  ],
  preview: {
    select: { title: 'organizationName', subtitle: 'country', verified: 'rpSpecialistVerified' },
    prepare({ title, subtitle, verified }) {
      return { title, subtitle: `${subtitle || ''} ${verified ? '• Verified RP/IRD' : ''}`.trim() }
    },
  },
})
