.. include:: ../Includes.rst.txt

======
Plugin
======

List View
=========

Add plugin to page
------------------

1. Add the Anthology plugin to the page where you want the list view to appear via the New Page Content Wizard.

.. figure:: ../_Images/Integrators/Plugin/add-plugin.png
   :alt: Add plugin

   Adding the Anthology plugin to a page

2. Configure the plugin, ensure the following minimum settings are applied:

.. figure:: ../_Images/Integrators/Plugin/configure-list.png
   :alt: Configure plugin

   Configuring the Anthology plugin in list mode

- **Display mode:** List
- **Model name:** Select your model. If your model is not listed, ensure it has been configured correctly, see :doc:`../QuickStart/Index` for instructions
- **Single page:** Select the page where the single view plugin is located (if required)
- **Record Storage Page:** Select where your records are stored

3. Configure filters (if required)

.. figure:: ../_Images/Integrators/Plugin/configure-filter.png
   :alt: Configure filters

   Configuring filters for the Anthology plugin

- Navigate to the **Filters** tab, and add any required filters. Anthology comes with a set of commonly used filter types already available, see :doc:`Filters` for more information

Single View
===========

1. Add the Anthology plugin to the page where you want the single view to appear via the New Page Content Wizard.

.. figure:: ../_Images/Integrators/Plugin/add-plugin.png
   :alt: Add plugin

   Adding the Anthology plugin to a page

2. Configure the plugin, ensure the following minimum settings are applied:

.. figure:: ../_Images/Integrators/Plugin/configure-single.png
	   :alt: Configure plugin

   Configuring the Anthology plugin in single view mode

- **Display mode:** Single
- **Model name:** Select your model. If your model is not listed, ensure it has been configured correctly: :doc:`../QuickStart/Index`
- **List page:** Select the page where the list view plugin is located
- **Record Storage Page:** Select where your records are stored

Output Formats
==============

A list or single view always renders as a normal page. Additional output formats can be enabled for API or JavaScript access, for example to load more results into the page without a full reload, or to read a single record as data.

On the plugin's **Output** tab (list and single mode):

- **Enable output formats:** Select the formats this plugin may serve. Anthology provides **HTML** (the rendered list or single template as an HTML response) and **JSON**. Developers can add further formats, see :doc:`../Developers/CustomOutputs`
- **Enable output fields:** Appears once an output format is enabled. Select the model fields that outputs which support field selection (JSON) may expose. The HTML output renders through the template, so ignores this setting

.. warning::
   Everything selected in **Enable output fields** is publicly readable by anyone who can request the page. Only select fields that are safe to make public.

Requesting an output format
---------------------------

Add the :samp:`output` argument to the URL of the list or single page, using the format's type (:samp:`html` or :samp:`json`):

.. code-block:: text

	/news?tx_llanthology_anthologyview[output]=json
	/news/my-record?tx_llanthology_anthologyview[output]=json

In both views:

- If the format is not enabled for the plugin, or does not exist, the normal page is returned
- Only the fields selected in **Enable output fields** are included. If none are selected, each record is returned as an empty object
- Relationship fields (images, categories and so on) are not converted by the JSON output and appear as empty objects, select simple fields such as text, numbers and dates

In the list view:

- Any filters, search terms or sorting in the request still apply, so a script can query the list in the same way as a visitor
- The JSON output is not paginated - it returns every record matching the current filters, not just the current page

In the single view:

- The JSON output is still a list, containing one object for the requested record, so a client can read list and single responses in the same way
- The HTML output renders the single view template
