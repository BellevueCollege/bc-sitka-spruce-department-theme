import twigPostFilterSidebar from "./post-filter-sidebar.twig";

const sampleDateFilterOptions = `
	<option value="#/2024/12/">December 2024&nbsp;(3)</option>
	<option value="#/2024/11/">November 2024&nbsp;(5)</option>
	<option value="#/2024/10/">October 2024&nbsp;(2)</option>
`;

const sampleCategoryFilterOptions = `
	<option value="#/category/announcements/">Announcements</option>
	<option value="#/category/events/">Events</option>
	<option value="#/category/news/">News</option>
`;

const postHomeUrl = "#/posts/";

export default {
	title: "Stories/Post Filter Sidebar",
	component: "post-filter-sidebar",
	tags: ["autodocs"],
	argTypes: {
		post_home_url: {
			name: "Clear all filters link",
			control: "boolean",
		},
	},
};

const Template = (args) => {
	const sidebarArgs = {
		...args,
		post_home_url: args.post_home_url ? postHomeUrl : null,
	};

	return `
		<div class="post-list-page">
			<div class="row">
				<div class="col-lg-4">
					${twigPostFilterSidebar(sidebarArgs)}
				</div>
			</div>
		</div>
	`;
};

export const Default = Template.bind({});
Default.args = {
	date_filter_options: sampleDateFilterOptions,
	category_filter_options: sampleCategoryFilterOptions,
	post_home_url: true,
};
