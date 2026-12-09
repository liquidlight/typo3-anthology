.. include:: ../Includes.rst.txt

=======
Filters
=======

Filtering options
=================

.. _integrators-filters-filter-mode:

Filter mode
-----------

.. figure:: ../_Images/Integrators/Filters/filter-mode.png
	   :alt: Filter mode selector

   Configuring Anthology's filter mode

The filter mode determines how filters are combined, if only one filter is available, this option is irrelevant.

**Match all**
	A record must match all the supplied filters in order to be returned, this will return fewer results, but the results returned will match the users' intent more closely. This would be useful for job vacancies for example, where a user will want to match specific criteria and exclude matches which aren't exact.

**Match any**
	A record will be returned if it matches any of the filters. This will return more results, but their correlation to what the user requires may be lower. This would be useful for news articles where a user may want to see any records which match a keyword, or are in a given category

Display modes
-------------

Most filters have multiple options for display modes (with the obvious exception of Keyword search):

**Dropdown**
	Renders a select box

**Checkbox**
	Actually a radio button, but "checkbox" makes it clearer for integrators

**Link**
	Renders a link, this will retain previously selected filters, but it will not retain values which have been entered since the page loaded

Pre-configured filters
======================

Pre-configured filters (known as pre-filters in the code) permanently restrict a list view to matching records. Records are limited to those matching these filters; they are not shown to visitors and cannot be changed or removed by them, although visitors may narrow the results further with their own filters.

They are added in the **Pre-configured Filters** field on the plugin's "Source" tab (list mode only), in the same way as regular filters.

**Pre-configured filter mode**
	Works like the :ref:`filter mode <integrators-filters-filter-mode>`, but only applies to the pre-configured filters: *Match all* (the default) or *Match any*. The pre-configured filters are combined using this mode, and the result is then combined with any visitor filters, so pre-configured filters always apply, regardless of the plugin's *Filter mode*.

.. note::
	Only Keyword search, Category, Inverse category and Curated list filters can currently be used as pre-configured filters; Date filters aren't yet supported. Curated list can only be used as a pre-configured filter.

.. note::
	A filter's pre-configured value is only shown while editing it from within the plugin's "Source" tab. If the same filter record is opened directly (for example from the page's record list), that value won't be shown or saved. Always edit pre-configured filters from within the plugin they're configured on.

Available filters
=================

.. seealso::
	For more detailed information on custom filters, see the :doc:`../Developers/CustomFilters` guide.

Keyword search
--------------

Keyword search allows users to search across multiple fields using a single search input. The available fields are configured through the filter, and any text based field configured in the record's TCA is available

.. figure:: ../_Images/Integrators/Filters/keyword-filter.png
	   :alt: Configure keyword filter

   Configuring Anthology's keyword filter

It is possible to include multiple fields in the keyword search, and results will be returned if they entered keyword is found in any of them

Category
--------

Category filters allow users to filter records based upon the records' selected TYPO3 categories	. Only one parent category should be selected per filter, if filtering across more than one category is required, another category filter should be added. Select the parent category for the filter categories, and all child categories will be included.

.. figure:: ../_Images/Integrators/Filters/category-filter.png
	   :alt: Configure category filter

   Configuring Anthology's category filter

Inverse category
----------------

Inverse category filters work like Category filters, but in reverse: records in the selected category are *excluded* from the results. A record is excluded if it has the selected category, even if it also has other categories. It is configured in the same way as a Category filter, and is most useful as a pre-configured filter to hide a set of records from a list.

Curated list
------------

Curated list filters restrict the list to a hand-picked set of records. Select the records to include in the filter; no other records will be listed. If no records are selected, nothing will be listed. This filter is only available as a pre-configured filter.

Date
----

Date filters allow filtering based upon datetime values, as well as selecting the field to filter by, it is also possible to configure what date options are available

**Relative**
	Will display dates relative to the current date.

	The following options are available:
		- 24 hours
		- 7 days
		- 1 month
		- 3 months
		- 6 months
		- 1 year

	This is useful for time sensitive records, for example displaying recently added job vacancies or frequently updated news.

**Months**
	Displays options based upon available months in the records. This will be constrained to the first and last date in the range of the selected field.

	This is useful for records which have a medium range time archive, for example, sporadically updated news or events

**Years**
	Displays options based upon available years in the records. This will be constrained to the first and last date in the range of the selected field.

	This is useful for records which have a large time archive, for example, infrequently updated news or events

.. figure:: ../_Images/Integrators/Filters/date-filter.png
	   :alt: Configure date filter

   Configuring Anthology's date filter

.. note::
	Date ranges are currently only available for past dates, future date ranges will be available in a future release.

.. note::
	Many models do not include datetime fields generated internally, for example, `crdate` or `tstamp`. In order to enable these fields for filtering, they must be added to the model's TCA configuration and if the model is an external model, added to the model (see: :doc:`../Developers/ExternalRepositories`)
